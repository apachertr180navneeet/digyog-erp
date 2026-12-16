<?php

namespace App\Console\Commands;

use App\Http\Controllers\AttendanceController;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AutoCheckoutAttendance extends Command
{
    protected $signature = 'attendance:auto-checkout';
    protected $description = 'Auto check-out all open attendance sessions and log out users daily at 7:00 PM IST';

    public function handle(): int
    {
        $nowUtc = Carbon::now('UTC');
        $nowIst = $nowUtc->copy()->setTimezone('Asia/Kolkata');

        // 1. Close all open breaks
        $openBreaks = DB::table('attendance_breaks')->whereNull('ended_at')->get();
        foreach ($openBreaks as $brk) {
            $mins = max(1, (int) Carbon::parse($brk->started_at, 'UTC')->diffInMinutes($nowUtc));
            DB::table('attendance_breaks')->where('id', $brk->id)->update([
                'ended_at' => $nowUtc,
                'duration_minutes' => $mins,
                'updated_at' => $nowUtc,
            ]);
        }

        // 2. Auto check-out all open attendance sessions
        $openSessions = DB::table('attendance_sessions')->whereNull('checked_out_at')->get();
        $count = 0;
        foreach ($openSessions as $session) {
            $mins = max(1, (int) Carbon::parse($session->checked_in_at, 'UTC')->diffInMinutes($nowUtc));
            DB::table('attendance_sessions')->where('id', $session->id)->update([
                'checked_out_at' => $nowUtc,
                'duration_minutes' => $mins,
                'source' => 'Auto 7PM',
                'updated_at' => $nowUtc,
            ]);
            AttendanceController::recalculateDay($session->attendance_day_id, $nowUtc, true, $nowIst, false);
            $count++;
        }

        // 3. Auto-logout all active sessions (if database session driver is used)
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->delete();
        }

        $this->info("Auto checked-out {$count} open session(s) and cleared active logins at {$nowIst->format('h:i A')} IST.");
        return self::SUCCESS;
    }
}
