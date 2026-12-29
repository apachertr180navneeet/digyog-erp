<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ErpModuleController extends Controller
{
    public function teams()
    {
        $teams = DB::table('teams')
            ->leftJoin('departments', 'teams.department_id', '=', 'departments.id')
            ->leftJoin('employees', 'teams.leader_id', '=', 'employees.id')
            ->select('teams.*', 'departments.name as dept_name', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as lead_name"))
            ->get();
        return view('modules.teams', compact('teams'));
    }

    public function timeTracking()
    {
        $user = Auth::user();
        $emp = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';
        $today = Carbon::today('Asia/Kolkata')->toDateString();
        $weekStart = Carbon::now('Asia/Kolkata')->startOfWeek()->toDateString();

        $q = DB::table('time_entries')
            ->join('employees', 'time_entries.employee_id', '=', 'employees.id')
            ->join('projects', 'time_entries.project_id', '=', 'projects.id')
            ->leftJoin('tasks', 'time_entries.task_id', '=', 'tasks.id')
            ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
            ->select(
                'time_entries.*',
                'employees.first_name',
                'employees.last_name',
                'employees.avatar_color',
                'projects.code as project_code',
                'projects.name as project_name',
                'tasks.code as task_code',
                'tasks.title as task_title',
                'tasks.status as task_status',
                'task_categories.name as category_name',
                'task_categories.color as cat_color',
                'task_categories.duration_minutes as cat_normal_mins',
                'task_categories.delay_minutes as cat_delay_mins'
            );

        if ($isEmployee) {
            $emp ? $q->where('time_entries.employee_id', $emp->id) : $q->whereRaw('1 = 0');
        }
        $entries = $q->orderByDesc('time_entries.id')->get();

        $runningEntry = $emp
            ? DB::table('time_entries')
                ->join('projects', 'time_entries.project_id', '=', 'projects.id')
                ->leftJoin('tasks', 'time_entries.task_id', '=', 'tasks.id')
                ->where('time_entries.employee_id', $emp->id)
                ->where('time_entries.is_running', true)
                ->select('time_entries.*', 'projects.code as project_code', 'projects.name as project_name', 'tasks.code as task_code')
                ->first()
            : null;

        $stats = [
            'today_mins' => (int) $entries->where('work_date', $today)->sum('duration_minutes'),
            'week_mins' => (int) $entries->where('work_date', '>=', $weekStart)->sum('duration_minutes'),
            'billable_count' => $entries->where('is_billable', true)->count(),
            'pending_count' => $entries->where('approval_status', 'Pending')->count(),
        ];

        $projects = DB::table('projects')->orderBy('name')->get();
        $tasks = DB::table('tasks')->orderByDesc('id')->get();
        return view('modules.time-tracking', compact('entries', 'projects', 'tasks', 'emp', 'runningEntry', 'stats'));
    }

    public function startTimer(Request $request)
    {
        $emp = Auth::user()->employee();
        if (!$emp) return back()->with('error', 'No employee profile linked to this user.');

        if (DB::table('time_entries')->where('employee_id', $emp->id)->where('is_running', true)->exists()) {
            return back()->with('error', 'Only one active timer is allowed per employee.');
        }

        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
        ]);

        $nowUtc = Carbon::now('UTC');
        DB::table('time_entries')->insert([
            'employee_id' => $emp->id,
            'project_id' => $data['project_id'],
            'task_id' => $data['task_id'] ?? null,
            'work_date' => $nowUtc->copy()->setTimezone('Asia/Kolkata')->toDateString(),
            'started_at' => $nowUtc,
            'duration_minutes' => 0,
            'source' => 'Timer',
            'is_running' => true,
            'is_billable' => true,
            'notes' => 'Live timer session',
            'approval_status' => 'Pending',
            'created_at' => $nowUtc,
            'updated_at' => $nowUtc,
        ]);

        return back()->with('success', 'Work timer started!');
    }

    public function stopTimer(int $id)
    {
        $entry = DB::table('time_entries')->where('id', $id)->where('is_running', true)->first();
        if (!$entry) return back()->with('error', 'No running timer found.');

        $nowUtc = Carbon::now('UTC');
        $mins = max(1, (int) Carbon::parse($entry->started_at)->diffInMinutes($nowUtc));
        DB::table('time_entries')->where('id', $id)->update([
            'ended_at' => $nowUtc,
            'duration_minutes' => $mins,
            'is_running' => false,
            'updated_at' => $nowUtc,
        ]);

        if ($entry->task_id) {
            DB::table('tasks')->where('id', $entry->task_id)->increment('actual_hours', round($mins / 60, 2));
        }

        return back()->with('success', "Timer stopped! Logged {$mins} minute(s) to timesheet.");
    }

    public function storeTimeEntry(Request $request)
    {
        $emp = Auth::user()->employee();
        if (!$emp) return back()->with('error', 'No employee profile linked to this user.');

        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'work_date' => 'required|date',
            'hours' => 'required|numeric|min:0.25|max:24',
            'is_billable' => 'nullable|boolean',
            'notes' => 'required|string|max:300',
        ]);
        DB::table('time_entries')->insert([
            'employee_id' => $emp->id,
            'project_id' => $data['project_id'],
            'task_id' => $data['task_id'] ?? null,
            'work_date' => $data['work_date'],
            'duration_minutes' => (int) round($data['hours'] * 60),
            'source' => 'Manual',
            'is_billable' => $request->boolean('is_billable', true),
            'notes' => $data['notes'],
            'approval_status' => 'Pending',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        return back()->with('success', 'Manual time entry logged for manager approval.');
    }

    public function destroyTimeEntry(Request $request, int $id)
    {
        DB::table('time_entries')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Time entry deleted.']);
        }
        return back()->with('success', 'Time entry deleted.');
    }

    public function performance()
    {
        $weights = DB::table('efficiency_weights')->get();
        $employees = DB::table('employees')->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select('employees.*', 'departments.name as dept_name')->get();
        return view('modules.performance', compact('weights', 'employees'));
    }

    public function updateWeights(Request $request)
    {
        $vals = $request->input('weights', []);
        $sum = array_sum(array_map('intval', $vals));
        if ($sum !== 100) {
            return back()->with('error', "Efficiency weights must total exactly 100% (got {$sum}%).");
        }
        foreach ($vals as $key => $pct) {
            DB::table('efficiency_weights')->where('metric_key', $key)->update(['weight_percent' => (int) $pct, 'updated_at' => now()]);
        }
        return back()->with('success', 'Efficiency weights updated (Total = 100%).');
    }

    public function calendar()
    {
        $user = Auth::user();
        $isEmployee = $user->roleSlug() === 'employee';
        $employee = $user->employee();

        $events = DB::table('calendar_events')->orderBy('start_date')->get();
        $holidays = DB::table('public_holidays')->orderBy('holiday_date')->get();

        $leaveQuery = DB::table('leave_requests')
            ->join('employees', 'leave_requests.employee_id', '=', 'employees.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->whereIn('leave_requests.stage', ['Final Approved', 'Manager Pending', 'HR Pending'])
            ->select(
                'leave_requests.*',
                'employees.employee_code',
                'employees.first_name',
                'employees.last_name',
                'leave_types.name as leave_type_name',
                'leave_types.code as type_code'
            )
            ->orderByDesc('leave_requests.from_date');

        if ($isEmployee) {
            $employee ? $leaveQuery->where('leave_requests.employee_id', $employee->id) : $leaveQuery->whereRaw('1 = 0');
        }
        $dbLeaves = $leaveQuery->get();

        // Include manual leaves entered directly in Attendance
        $approvedMap = \App\Http\Controllers\LeaveController::getApprovedLeaveDateMap($isEmployee ? ($employee?->id ?? 0) : null);
        $manualLeaveQuery = DB::table('attendance_days')
            ->join('employees', 'attendance_days.employee_id', '=', 'employees.id')
            ->where(function ($w) {
                $w->whereIn('attendance_days.status', ['Leave', 'On Leave'])
                  ->orWhere(function ($w2) {
                      $w2->where('attendance_days.status', 'Half Day')
                         ->whereIn('attendance_days.entry_type', ['MANUAL ENTRY', 'CORRECTED']);
                  });
            })
            ->where(function ($w) {
                $w->whereNull('attendance_days.source')
                  ->orWhere('attendance_days.source', '!=', 'Leave Approval');
            })
            ->select('attendance_days.*', 'employees.employee_code', 'employees.first_name', 'employees.last_name')
            ->orderByDesc('attendance_days.attendance_date');

        if ($isEmployee) {
            $employee ? $manualLeaveQuery->where('attendance_days.employee_id', $employee->id) : $manualLeaveQuery->whereRaw('1 = 0');
        }

        $manualLeaves = $manualLeaveQuery->get()
            ->filter(function ($m) use ($approvedMap) {
                $dStr = Carbon::parse($m->attendance_date)->toDateString();
                return empty($approvedMap[$m->employee_id][$dStr]);
            })
            ->map(function ($m) {
                $isAutoLeave = ($m->source ?? null) === 'Auto Leave';
                return (object) [
                    'request_code' => ($isAutoLeave ? 'AUTO-' : 'MAN-') . $m->id,
                    'employee_code' => $m->employee_code,
                    'first_name' => $m->first_name,
                    'last_name' => $m->last_name,
                    'leave_type_name' => $isAutoLeave ? 'Auto Leave' : 'Manual Leave',
                    'type_code' => $isAutoLeave ? 'AUTO' : ($m->entry_type === 'CORRECTED' ? 'CORRECTED' : 'MANUAL'),
                    'from_date' => Carbon::parse($m->attendance_date)->toDateString(),
                    'to_date' => Carbon::parse($m->attendance_date)->toDateString(),
                    'total_days' => $m->status === 'Half Day' ? 0.5 : 1.0,
                    'day_part' => $m->status === 'Half Day' ? 'Half Day' : 'Full Day',
                    'stage' => 'Final Approved',
                ];
            })
            ->values();

        $leaves = $dbLeaves->concat($manualLeaves)->sortByDesc('from_date')->values();

        return view('modules.calendar', compact('events', 'holidays', 'leaves'));
    }

    public function reports()
    {
        return view('modules.reports');
    }

    public function notifications()
    {
        $notifications = DB::table('app_notifications')
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        DB::table('app_notifications')
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'updated_at' => now()]);

        return view('modules.notifications', compact('notifications'));
    }

    public function pollNotifications()
    {
        $uid = Auth::id();
        $unread = DB::table('app_notifications')
            ->where('user_id', $uid)
            ->where('is_read', false)
            ->count();

        $latest = DB::table('app_notifications')
            ->where('user_id', $uid)
            ->where('is_read', false)
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'category', 'title', 'message', 'link_url', 'created_at']);

        return response()->json([
            'unread_count' => $unread,
            'latest' => $latest,
        ]);
    }

    public function markNotificationsRead()
    {
        DB::table('app_notifications')
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true, 'updated_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function savePushSubscription(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'keys.p256dh' => 'nullable|string',
            'keys.auth' => 'nullable|string',
            'contentEncoding' => 'nullable|string|max:30',
        ]);

        $hash = hash('sha256', $data['endpoint']);
        $now = now();

        DB::table('push_subscriptions')->updateOrInsert(
            ['endpoint_hash' => $hash],
            [
                'user_id' => Auth::id(),
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'] ?? null,
                'auth' => $data['keys']['auth'] ?? null,
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function settings()
    {
        $settings = DB::table('settings')->get();
        $departments = DB::table('departments')->get();
        $holidays = DB::table('public_holidays')->get();
        $auditLogs = DB::table('audit_logs')->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->select('audit_logs.*', 'users.email')->orderByDesc('audit_logs.id')->limit(20)->get();
        return view('modules.settings', compact('settings', 'departments', 'holidays', 'auditLogs'));
    }

    public function profile(Request $request)
    {
        $user = Auth::user();
        $employee = $user->employee();
        $calMonth = (int) $request->query('month', Carbon::now('Asia/Kolkata')->month);
        $calYear = (int) $request->query('year', Carbon::now('Asia/Kolkata')->year);
        $calRecords = $employee
            ? app(\App\Services\AttendanceService::class)->getCalendarDataForEmployee($employee->id, $calYear, $calMonth)
            : collect();

        return view('modules.profile', compact('user', 'employee', 'calMonth', 'calYear', 'calRecords'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
            'emergency_contact' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'skills' => 'nullable|string|max:500',
        ]);

        DB::table('users')->where('id', $user->id)->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'updated_at' => now(),
        ]);

        $employee = $user->employee();
        if ($employee) {
            $parts = preg_split('/\s+/', trim($data['name']), 2);
            DB::table('employees')->where('id', $employee->id)->update([
                'first_name' => $parts[0] ?? $data['name'],
                'last_name' => $parts[1] ?? '',
                'phone' => $data['phone'] ?? null,
                'emergency_contact' => $data['emergency_contact'] ?? null,
                'address' => $data['address'] ?? null,
                'skills' => $data['skills'] ?? null,
                'updated_at' => now(),
            ]);
        }

        DB::table('audit_logs')->insert([
            'user_id' => $user->id,
            'module' => 'Profile',
            'action' => 'Profile Updated',
            'description' => $data['email'] . ' updated profile details.',
            'ip_address' => $request->ip(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return back()->with('success', 'Profile updated successfully!');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed',
        ]);

        DB::table('users')->where('id', $user->id)->update([
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Password changed successfully!');
    }
}
