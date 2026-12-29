<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public static function getPolicy(): array
    {
        $rows = DB::table('settings')->where('group', 'attendance')->pluck('value', 'key');

        $shiftStart = $rows['att_shift_start'] ?? '09:00';
        $halfDayAfterHours = (float) ($rows['att_half_day_after_hours'] ?? 3);
        $shiftEnd = $rows['att_shift_end'] ?? '18:00';
        $autoLogout = $rows['att_auto_logout_time'] ?? '19:00';
        $graceMinutes = (int) ($rows['att_grace_minutes'] ?? 0);
        $fullDayHours = (float) ($rows['att_full_day_hours'] ?? 9);
        $halfDayMinHours = (float) ($rows['att_half_day_min_hours'] ?? 4.5);

        $halfDayAfterTime = Carbon::createFromFormat('H:i', $shiftStart, 'Asia/Kolkata')
            ->addMinutes((int) round($halfDayAfterHours * 60))
            ->format('H:i');

        $lateAfterTime = Carbon::createFromFormat('H:i', $shiftStart, 'Asia/Kolkata')
            ->addMinutes($graceMinutes)
            ->format('H:i');

        return [
            'shift_start' => $shiftStart,
            'grace_minutes' => $graceMinutes,
            'late_after' => $lateAfterTime,
            'half_day_after_hours' => $halfDayAfterHours,
            'half_day_after' => $halfDayAfterTime,
            'shift_end' => $shiftEnd,
            'full_day_hours' => $fullDayHours,
            'full_day_minutes' => (int) round($fullDayHours * 60),
            'half_day_min_hours' => $halfDayMinHours,
            'half_day_minutes' => (int) round($halfDayMinHours * 60),
            'auto_logout_time' => $autoLogout,
        ];
    }

    public function index(Request $request)
    {
        $today = $request->query('date', Carbon::today('Asia/Kolkata')->toDateString());
        $user = Auth::user();
        $employee = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';
        $policy = self::getPolicy();

        $activeSession = $employee
            ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first()
            : null;
        $activeBreak = $activeSession
            ? DB::table('attendance_breaks')->where('attendance_session_id', $activeSession->id)->whereNull('ended_at')->latest()->first()
            : null;

        $dailyQ = DB::table('attendance_days')
            ->join('employees', 'attendance_days.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->where('attendance_days.attendance_date', $today)
            ->select(
                'attendance_days.*',
                'employees.employee_code',
                'employees.first_name',
                'employees.last_name',
                'departments.name as dept_name',
                DB::raw('(SELECT MIN(checked_in_at) FROM attendance_sessions WHERE attendance_sessions.attendance_day_id = attendance_days.id) as first_check_in'),
                DB::raw('(SELECT MAX(checked_out_at) FROM attendance_sessions WHERE attendance_sessions.attendance_day_id = attendance_days.id) as last_check_out')
            );

        if ($isEmployee) {
            $employee ? $dailyQ->where('attendance_days.employee_id', $employee->id) : $dailyQ->whereRaw('1 = 0');
        } elseif ($empId = $request->query('employee_id')) {
            $dailyQ->where('attendance_days.employee_id', $empId);
        }
        $daily = $dailyQ->orderBy('employees.first_name')->get();

        $sessionsQ = DB::table('attendance_sessions')
            ->join('employees', 'attendance_sessions.employee_id', '=', 'employees.id')
            ->select('attendance_sessions.*', 'employees.first_name', 'employees.last_name', 'employees.employee_code')
            ->orderByDesc('attendance_sessions.id')->limit(15);
        if ($isEmployee && $employee) {
            $sessionsQ->where('attendance_sessions.employee_id', $employee->id);
        }
        $sessions = $sessionsQ->get();

        $pendingRequestsCount = DB::table('attendance_corrections')->where('status', 'Pending')->count();
        $employeesList = $isEmployee ? collect() : DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();

        return view('attendance.index', compact(
            'today', 'employee', 'policy', 'activeSession', 'activeBreak', 'daily', 'sessions', 'pendingRequestsCount', 'employeesList'
        ));
    }

    public function settings()
    {
        if (Auth::user()->roleSlug() !== 'admin') {
            abort(403, 'Only Admin can view or update Attendance Settings.');
        }
        $policy = self::getPolicy();
        return view('attendance.settings', compact('policy'));
    }

    public function saveSettings(Request $request)
    {
        if (Auth::user()->roleSlug() !== 'admin') {
            abort(403, 'Only Admin can update Attendance Settings.');
        }

        $data = $request->validate([
            'att_shift_start' => 'required|date_format:H:i',
            'att_grace_minutes' => 'required|integer|min:0|max:120',
            'att_half_day_after_hours' => 'required|numeric|min:0.5|max:8',
            'att_shift_end' => 'required|date_format:H:i',
            'att_full_day_hours' => 'required|numeric|min:1|max:16',
            'att_half_day_min_hours' => 'required|numeric|min:0.5|max:12',
            'att_auto_logout_time' => 'required|date_format:H:i',
        ]);

        $now = now();
        foreach ($data as $key => $val) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['group' => 'attendance', 'value' => (string) $val, 'updated_at' => $now, 'created_at' => $now]
            );
        }

        DB::table('audit_logs')->insert([
            'user_id' => Auth::id(),
            'module' => 'Attendance',
            'action' => 'Updated Attendance Settings',
            'description' => "Shift {$data['att_shift_start']} - {$data['att_shift_end']}, Half-day +{$data['att_half_day_after_hours']}h, Auto-logout {$data['att_auto_logout_time']} IST.",
            'ip_address' => $request->ip(),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        return back()->with('success', 'Attendance Settings updated! New rules apply immediately across Check-In, Check-Out & Auto-Logout.');
    }

    public function checkIn()
    {
        $employee = Auth::user()->employee();
        if (!$employee) return back()->with('error', 'No employee profile linked to this user.');

        $existing = DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->exists();
        if ($existing) return back()->with('error', 'An active attendance session is already running.');

        $policy = self::getPolicy();
        $nowUtc = Carbon::now('UTC');
        $nowIst = $nowUtc->copy()->setTimezone('Asia/Kolkata');
        $todayIst = $nowIst->toDateString();
        $timeIst = $nowIst->format('H:i');

        $isHalfDayCheckIn = $timeIst >= $policy['half_day_after'];
        $isLate = $timeIst > $policy['late_after'] && !$isHalfDayCheckIn;
        $status = $isHalfDayCheckIn ? 'Half Day' : ($isLate ? 'Late' : 'Present');

        DB::transaction(function () use ($employee, $nowUtc, $todayIst, $isLate, $status) {
            $day = DB::table('attendance_days')->where('employee_id', $employee->id)->where('attendance_date', $todayIst)->first();
            $dayId = $day ? $day->id : DB::table('attendance_days')->insertGetId([
                'employee_id' => $employee->id,
                'attendance_date' => $todayIst,
                'status' => $status,
                'is_late' => $isLate,
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
            DB::table('attendance_sessions')->insert([
                'attendance_day_id' => $dayId,
                'employee_id' => $employee->id,
                'checked_in_at' => $nowUtc,
                'source' => 'Web',
                'created_at' => $nowUtc,
                'updated_at' => $nowUtc,
            ]);
        });

        // Auto-mark any missed working days since last attendance as Leave & enforce Sandwich Rule
        $attService = app(\App\Services\AttendanceService::class);
        $attService->backfillMissedDaysAsLeave($employee->id, $todayIst);
        if ($status === 'Half Day') {
            LeaveController::ensureEmployeeBalancesForYear($employee->id, $nowIst->year);
            $attService->syncUnlockedPayrollForMonth($employee->id, $todayIst);
        }

        $endLabel = Carbon::createFromFormat('H:i', $policy['shift_end'])->format('h:i A');
        $logoutLabel = Carbon::createFromFormat('H:i', $policy['auto_logout_time'])->format('h:i A');
        return back()->with('success', "Checked in at {$nowIst->format('h:i A')} IST ({$status}). Shift ends {$endLabel} • Auto logout {$logoutLabel}.");
    }

    public function startBreak(Request $request)
    {
        $employee = Auth::user()->employee();
        $session = $employee ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first() : null;
        if (!$session) return back()->with('error', 'Breaks can only start during an active attendance session.');

        $openBreak = DB::table('attendance_breaks')->where('attendance_session_id', $session->id)->whereNull('ended_at')->exists();
        if ($openBreak) return back()->with('error', 'You already have an active break.');

        DB::table('attendance_breaks')->insert([
            'attendance_session_id' => $session->id,
            'employee_id' => $employee->id,
            'break_type' => $request->input('break_type', 'Lunch'),
            'started_at' => Carbon::now('UTC'),
            'created_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);
        return back()->with('success', 'Break started.');
    }

    public function endBreak()
    {
        $employee = Auth::user()->employee();
        $brk = $employee ? DB::table('attendance_breaks')->where('employee_id', $employee->id)->whereNull('ended_at')->latest()->first() : null;
        if (!$brk) return back()->with('error', 'No active break found.');

        $now = Carbon::now('UTC');
        $mins = max(1, (int) Carbon::parse($brk->started_at, 'UTC')->diffInMinutes($now));
        DB::table('attendance_breaks')->where('id', $brk->id)->update(['ended_at' => $now, 'duration_minutes' => $mins, 'updated_at' => $now]);

        $session = DB::table('attendance_sessions')->where('id', $brk->attendance_session_id)->first();
        if ($session) {
            self::recalculateDay($session->attendance_day_id, $now, false);
        }
        return back()->with('success', "Break ended ({$mins} min recorded).");
    }

    public function checkOut()
    {
        $employee = Auth::user()->employee();
        $session = $employee ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first() : null;
        if (!$session) return back()->with('error', 'No active check-in session found.');

        $openBreak = DB::table('attendance_breaks')->where('attendance_session_id', $session->id)->whereNull('ended_at')->exists();
        if ($openBreak) return back()->with('error', 'Please end your active break before checking out.');

        $policy = self::getPolicy();
        $nowUtc = Carbon::now('UTC');
        $nowIst = $nowUtc->copy()->setTimezone('Asia/Kolkata');
        $mins = max(1, (int) Carbon::parse($session->checked_in_at, 'UTC')->diffInMinutes($nowUtc));
        $crossesMidnight = Carbon::parse($session->checked_in_at, 'UTC')->setTimezone('Asia/Kolkata')->toDateString() !== $nowIst->toDateString();

        DB::table('attendance_sessions')->where('id', $session->id)->update([
            'checked_out_at' => $nowUtc,
            'duration_minutes' => $mins,
            'updated_at' => $nowUtc,
        ]);

        $net = self::recalculateDay($session->attendance_day_id, $nowUtc, true, $nowIst, $crossesMidnight);
        $hrs = intdiv($net, 60);
        $rem = $net % 60;

        return back()->with('success', "Checked out at {$nowIst->format('h:i A')} IST. Total net working: {$hrs}h {$rem}m / {$policy['full_day_hours']}h.");
    }

    public static function recalculateDay(int $dayId, Carbon $nowUtc, bool $onCheckout = false, ?Carbon $checkoutIst = null, bool $crossesMidnight = false): int
    {
        $policy = self::getPolicy();
        $gross = (int) DB::table('attendance_sessions')->where('attendance_day_id', $dayId)->sum('duration_minutes');
        $breaks = (int) DB::table('attendance_breaks')
            ->join('attendance_sessions', 'attendance_breaks.attendance_session_id', '=', 'attendance_sessions.id')
            ->where('attendance_sessions.attendance_day_id', $dayId)
            ->sum('attendance_breaks.duration_minutes');
        $net = max(0, $gross - $breaks);

        $update = [
            'gross_minutes' => $gross,
            'break_minutes' => $breaks,
            'net_minutes' => $net,
            'updated_at' => $nowUtc,
        ];

        if ($onCheckout && $checkoutIst) {
            $day = DB::table('attendance_days')->where('id', $dayId)->first();
            $update['is_early_departure'] = $checkoutIst->format('H:i') < $policy['shift_end'];
            $update['crosses_midnight'] = $crossesMidnight;
            if ($net < $policy['full_day_minutes'] || ($day && $day->status === 'Half Day')) {
                $update['status'] = 'Half Day';
            } else {
                $update['status'] = ($day && $day->is_late) ? 'Late' : 'Present';
            }
        }

        DB::table('attendance_days')->where('id', $dayId)->update($update);
        if ($onCheckout) {
            $dayRow = DB::table('attendance_days')->where('id', $dayId)->first(['employee_id', 'attendance_date']);
            if ($dayRow) {
                $dCarbon = Carbon::parse($dayRow->attendance_date);
                LeaveController::ensureEmployeeBalancesForYear((int) $dayRow->employee_id, $dCarbon->year);
                app(\App\Services\AttendanceService::class)->syncUnlockedPayrollForMonth((int) $dayRow->employee_id, $dCarbon->toDateString());
            }
        }
        return $net;
    }
}
