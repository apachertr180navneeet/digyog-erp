<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    public function index()
    {
        $today = Carbon::today('Asia/Kolkata')->toDateString();
        $employee = Auth::user()->employee();

        $activeSession = $employee
            ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first()
            : null;
        $activeBreak = $activeSession
            ? DB::table('attendance_breaks')->where('attendance_session_id', $activeSession->id)->whereNull('ended_at')->latest()->first()
            : null;

        $daily = DB::table('attendance_days')
            ->join('employees', 'attendance_days.employee_id', '=', 'employees.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->where('attendance_days.attendance_date', $today)
            ->select('attendance_days.*', 'employees.employee_code', 'employees.first_name', 'employees.last_name', 'departments.name as dept_name')
            ->get();

        $sessions = DB::table('attendance_sessions')
            ->join('employees', 'attendance_sessions.employee_id', '=', 'employees.id')
            ->select('attendance_sessions.*', 'employees.first_name', 'employees.last_name', 'employees.employee_code')
            ->orderByDesc('attendance_sessions.id')->limit(15)->get();

        $corrections = DB::table('attendance_corrections')
            ->join('employees', 'attendance_corrections.employee_id', '=', 'employees.id')
            ->select('attendance_corrections.*', 'employees.first_name', 'employees.last_name', 'employees.employee_code')
            ->orderByDesc('attendance_corrections.id')->get();

        return view('attendance.index', compact('today', 'employee', 'activeSession', 'activeBreak', 'daily', 'sessions', 'corrections'));
    }

    public function checkIn()
    {
        $employee = Auth::user()->employee();
        if (!$employee) return back()->with('error', 'No employee profile linked to this user.');

        // Enforce: NO overlapping sessions
        $existing = DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->exists();
        if ($existing) return back()->with('error', 'An active attendance session is already running.');

        $nowUtc = Carbon::now('UTC');
        $todayIst = $nowUtc->copy()->setTimezone('Asia/Kolkata')->toDateString();
        $isLate = $nowUtc->copy()->setTimezone('Asia/Kolkata')->format('H:i') > '09:45';

        DB::transaction(function () use ($employee, $nowUtc, $todayIst, $isLate) {
            $day = DB::table('attendance_days')->where('employee_id', $employee->id)->where('attendance_date', $todayIst)->first();
            $dayId = $day ? $day->id : DB::table('attendance_days')->insertGetId([
                'employee_id' => $employee->id, 'attendance_date' => $todayIst,
                'status' => $isLate ? 'Late' : 'Present', 'is_late' => $isLate,
                'created_at' => $nowUtc, 'updated_at' => $nowUtc,
            ]);
            DB::table('attendance_sessions')->insert([
                'attendance_day_id' => $dayId, 'employee_id' => $employee->id,
                'checked_in_at' => $nowUtc, 'source' => 'Web',
                'created_at' => $nowUtc, 'updated_at' => $nowUtc,
            ]);
        });

        return back()->with('success', 'Checked in successfully (server UTC stored, displayed in IST).');
    }

    public function startBreak(Request $request)
    {
        $employee = Auth::user()->employee();
        $session = $employee ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first() : null;
        if (!$session) return back()->with('error', 'Breaks can only start during an active attendance session.');

        $openBreak = DB::table('attendance_breaks')->where('attendance_session_id', $session->id)->whereNull('ended_at')->exists();
        if ($openBreak) return back()->with('error', 'You already have an active break.');

        DB::table('attendance_breaks')->insert([
            'attendance_session_id' => $session->id, 'employee_id' => $employee->id,
            'break_type' => $request->input('break_type', 'Lunch'),
            'started_at' => Carbon::now('UTC'),
            'created_at' => Carbon::now('UTC'), 'updated_at' => Carbon::now('UTC'),
        ]);
        return back()->with('success', 'Break started.');
    }

    public function endBreak()
    {
        $employee = Auth::user()->employee();
        $brk = $employee ? DB::table('attendance_breaks')->where('employee_id', $employee->id)->whereNull('ended_at')->latest()->first() : null;
        if (!$brk) return back()->with('error', 'No active break found.');

        $now = Carbon::now('UTC');
        $mins = max(1, (int) Carbon::parse($brk->started_at)->diffInMinutes($now));
        DB::table('attendance_breaks')->where('id', $brk->id)->update(['ended_at' => $now, 'duration_minutes' => $mins, 'updated_at' => $now]);

        // Recompute attendance_day totals
        $session = DB::table('attendance_sessions')->where('id', $brk->attendance_session_id)->first();
        if ($session) {
            $totBreak = DB::table('attendance_breaks')
                ->join('attendance_sessions', 'attendance_breaks.attendance_session_id', '=', 'attendance_sessions.id')
                ->where('attendance_sessions.attendance_day_id', $session->attendance_day_id)
                ->sum('attendance_breaks.duration_minutes');
            $day = DB::table('attendance_days')->where('id', $session->attendance_day_id)->first();
            DB::table('attendance_days')->where('id', $session->attendance_day_id)->update([
                'break_minutes' => $totBreak,
                'net_minutes' => max(0, ($day->gross_minutes ?? 0) - $totBreak),
                'updated_at' => $now,
            ]);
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

        $now = Carbon::now('UTC');
        $mins = max(1, (int) Carbon::parse($session->checked_in_at)->diffInMinutes($now));
        $crossesMidnight = Carbon::parse($session->checked_in_at)->setTimezone('Asia/Kolkata')->toDateString()
            !== $now->copy()->setTimezone('Asia/Kolkata')->toDateString();

        DB::table('attendance_sessions')->where('id', $session->id)->update([
            'checked_out_at' => $now, 'duration_minutes' => $mins, 'updated_at' => $now,
        ]);

        $gross = DB::table('attendance_sessions')->where('attendance_day_id', $session->attendance_day_id)->sum('duration_minutes');
        $breaks = DB::table('attendance_breaks')
            ->join('attendance_sessions', 'attendance_breaks.attendance_session_id', '=', 'attendance_sessions.id')
            ->where('attendance_sessions.attendance_day_id', $session->attendance_day_id)
            ->sum('attendance_breaks.duration_minutes');
        $net = max(0, $gross - $breaks);

        DB::table('attendance_days')->where('id', $session->attendance_day_id)->update([
            'gross_minutes' => $gross, 'break_minutes' => $breaks, 'net_minutes' => $net,
            'crosses_midnight' => $crossesMidnight, 'updated_at' => $now,
        ]);

        return back()->with('success', "Checked out! Net working duration updated ({$net} mins).");
    }
}
