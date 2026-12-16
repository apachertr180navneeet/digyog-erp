<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AttendanceController;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AutoLogoutAtSevenPm
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $nowUtc = Carbon::now('UTC');
            $nowIst = $nowUtc->copy()->setTimezone('Asia/Kolkata');

            $policy = AttendanceController::getPolicy();
            $logoutTime = $policy['auto_logout_time'];
            [$lh, $lm] = array_map('intval', explode(':', $logoutTime));

            // At or after configured auto-logout time (IST), auto check-out any open session started before cutoff
            if ($nowIst->format('H:i') >= $logoutTime) {
                $cutoffIst = $nowIst->copy()->setTime($lh, $lm, 0);
                $cutoffUtc = $cutoffIst->copy()->setTimezone('UTC');
                $employee = Auth::user()->employee();

                if ($employee) {
                    $openSession = DB::table('attendance_sessions')
                        ->where('employee_id', $employee->id)
                        ->whereNull('checked_out_at')
                        ->where('checked_in_at', '<', $cutoffUtc)
                        ->first();

                    if ($openSession) {
                        // Close any open breaks first
                        $openBreaks = DB::table('attendance_breaks')
                            ->where('attendance_session_id', $openSession->id)
                            ->whereNull('ended_at')
                            ->get();
                        foreach ($openBreaks as $brk) {
                            $bMins = max(1, (int) Carbon::parse($brk->started_at, 'UTC')->diffInMinutes($cutoffUtc));
                            DB::table('attendance_breaks')->where('id', $brk->id)->update([
                                'ended_at' => $cutoffUtc,
                                'duration_minutes' => $bMins,
                                'updated_at' => $nowUtc,
                            ]);
                        }

                        // Close attendance session at 7:00 PM IST
                        $sMins = max(1, (int) Carbon::parse($openSession->checked_in_at, 'UTC')->diffInMinutes($cutoffUtc));
                        DB::table('attendance_sessions')->where('id', $openSession->id)->update([
                            'checked_out_at' => $cutoffUtc,
                            'duration_minutes' => $sMins,
                            'source' => 'Auto 7PM',
                            'updated_at' => $nowUtc,
                        ]);

                        AttendanceController::recalculateDay($openSession->attendance_day_id, $nowUtc, true, $cutoffIst, false);

                        // Auto-logout user
                        Auth::logout();
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();

                        $logoutLabel = Carbon::createFromFormat('H:i', $logoutTime)->format('h:i A');
                        return redirect()->route('login')
                            ->withErrors(['email' => "You were automatically checked out and logged out at {$logoutLabel} IST."]);
                    }
                }
            }
        }

        return $next($request);
    }
}
