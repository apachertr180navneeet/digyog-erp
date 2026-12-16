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
            ->select(
                'time_entries.*',
                'employees.first_name',
                'employees.last_name',
                'employees.avatar_color',
                'projects.code as project_code',
                'projects.name as project_name',
                'tasks.code as task_code',
                'tasks.title as task_title'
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

    public function dailyReports(Request $request)
    {
        $user = Auth::user();
        $emp = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';
        $today = Carbon::today('Asia/Kolkata')->toDateString();

        $q = DB::table('daily_reports')
            ->join('employees', 'daily_reports.employee_id', '=', 'employees.id')
            ->leftJoin('projects', 'daily_reports.project_id', '=', 'projects.id')
            ->leftJoin('tasks', 'daily_reports.task_id', '=', 'tasks.id')
            ->select(
                'daily_reports.*',
                'employees.first_name',
                'employees.last_name',
                'employees.employee_code',
                'employees.avatar_color',
                'projects.code as project_code',
                'projects.name as project_name',
                'tasks.code as task_code',
                'tasks.title as task_title'
            );

        if ($isEmployee) {
            $emp ? $q->where('daily_reports.employee_id', $emp->id) : $q->whereRaw('1 = 0');
        }
        if ($st = $request->query('status')) {
            $q->where('daily_reports.status', $st);
        }
        if ($pid = $request->query('project_id')) {
            $q->where('daily_reports.project_id', $pid);
        }

        $reports = $q->orderByDesc('daily_reports.report_date')->orderByDesc('daily_reports.id')->get();
        $stats = [
            'total' => $reports->count(),
            'today' => $reports->where('report_date', $today)->count(),
            'approved' => $reports->where('status', 'Approved')->count(),
            'pending' => $reports->where('status', 'Submitted')->count(),
        ];

        $employees = $isEmployee && $emp
            ? collect([$emp])
            : DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $projects = DB::table('projects')->orderBy('name')->get();
        $tasks = DB::table('tasks')->orderByDesc('id')->get();

        // Build map of employee_id -> assigned project_ids for cascading dropdowns
        $empProjectsMap = [];
        foreach ($employees as $e) {
            $pIds = DB::table('project_members')->where('employee_id', $e->id)->pluck('project_id')
                ->merge(DB::table('projects')->where('manager_id', $e->id)->pluck('id'))
                ->merge(DB::table('tasks')->where('assignee_id', $e->id)->pluck('project_id'))
                ->unique()->values()->toArray();
            $empProjectsMap[$e->id] = $pIds;
        }

        return view('modules.daily-reports', compact('reports', 'stats', 'employees', 'projects', 'tasks', 'emp', 'isEmployee', 'empProjectsMap'));
    }

    public function storeDailyReport(Request $request)
    {
        $user = Auth::user();
        $emp = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';

        $data = $request->validate([
            'employee_id' => $isEmployee ? 'nullable' : 'required|exists:employees,id',
            'project_id' => 'nullable|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'report_date' => 'required|date',
            'work_completed' => 'required|string',
            'pending_work' => 'nullable|string',
            'blockers' => 'nullable|string',
            'next_day_plan' => 'nullable|string',
            'hours_spent' => 'required|numeric|min:0.5|max:24',
        ]);

        $employeeId = $isEmployee ? ($emp?->id) : (int) $data['employee_id'];
        if (!$employeeId) return back()->with('error', 'No employee profile linked to this user.');

        DB::table('daily_reports')->updateOrInsert(
            ['employee_id' => $employeeId, 'report_date' => $data['report_date']],
            [
                'project_id' => $data['project_id'] ?? null,
                'task_id' => $data['task_id'] ?? null,
                'work_completed' => $data['work_completed'],
                'pending_work' => $data['pending_work'] ?? null,
                'blockers' => $data['blockers'] ?? null,
                'next_day_plan' => $data['next_day_plan'] ?? null,
                'hours_spent' => $data['hours_spent'],
                'status' => 'Submitted',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
        return back()->with('success', 'Daily work report saved!');
    }

    public function approveDailyReport(int $id)
    {
        DB::table('daily_reports')->where('id', $id)->update([
            'status' => 'Approved',
            'reviewed_by' => Auth::id(),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Daily report approved!');
    }

    public function rejectDailyReport(int $id)
    {
        DB::table('daily_reports')->where('id', $id)->update([
            'status' => 'Rejected',
            'reviewed_by' => Auth::id(),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Daily report rejected.');
    }

    public function destroyDailyReport(Request $request, int $id)
    {
        DB::table('daily_reports')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Daily report deleted.']);
        }
        return back()->with('success', 'Daily report deleted.');
    }

    public function autoGenerateDailyReports(Request $request)
    {
        $user = Auth::user();
        $isEmployee = $user->roleSlug() === 'employee';
        $date = $request->input('report_date', Carbon::today('Asia/Kolkata')->toDateString());

        $emps = $isEmployee
            ? ($user->employee() ? collect([$user->employee()]) : collect())
            : DB::table('employees')->where('status', 'Active')->get();

        $generated = 0;
        foreach ($emps as $e) {
            // Skip already-approved reports
            $existing = DB::table('daily_reports')->where('employee_id', $e->id)->where('report_date', $date)->first();
            if ($existing && $existing->status === 'Approved') {
                continue;
            }

            $att = DB::table('attendance_days')->where('employee_id', $e->id)->where('attendance_date', $date)->first();
            $timeEntries = DB::table('time_entries')
                ->join('projects', 'time_entries.project_id', '=', 'projects.id')
                ->leftJoin('tasks', 'time_entries.task_id', '=', 'tasks.id')
                ->where('time_entries.employee_id', $e->id)
                ->where('time_entries.work_date', $date)
                ->select('time_entries.*', 'projects.code as project_code', 'tasks.code as task_code', 'tasks.title as task_title')
                ->get();

            $completedTasks = DB::table('tasks')->where('assignee_id', $e->id)->where('status', 'Completed')->get();
            $pendingTasks = DB::table('tasks')->where('assignee_id', $e->id)->whereNotIn('status', ['Completed', 'On Hold'])->get();

            $timeMins = (int) $timeEntries->sum('duration_minutes');
            $attMins = (int) ($att->net_minutes ?? 0);
            $hoursSpent = round(max($timeMins, $attMins) / 60, 2);

            $primaryProjId = $timeEntries->first()->project_id
                ?? $pendingTasks->first()->project_id
                ?? $completedTasks->first()->project_id
                ?? null;
            $primaryTaskId = $timeEntries->first()->task_id
                ?? $pendingTasks->first()->id
                ?? $completedTasks->first()->id
                ?? null;

            $completedLines = [];
            if ($att) {
                $completedLines[] = "Attendance: {$att->status} (Net: " . intdiv($attMins, 60) . 'h ' . ($attMins % 60) . 'm, Break: ' . ($att->break_minutes ?? 0) . 'm)';
            }
            foreach ($completedTasks as $t) {
                $completedLines[] = "✓ {$t->code}: {$t->title} (Completed)";
            }
            foreach ($timeEntries as $te) {
                $completedLines[] = "• Logged {$te->duration_minutes}m on {$te->project_code}" . ($te->task_code ? " ({$te->task_code})" : '');
            }
            $workCompleted = !empty($completedLines)
                ? implode("\n", $completedLines)
                : 'Auto-generated: No attendance or completed task logs recorded yet for this date.';

            $pendingLines = $pendingTasks->map(fn ($t) => "• {$t->code}: {$t->title} [{$t->status}]")->toArray();
            $pendingText = !empty($pendingLines) ? implode("\n", $pendingLines) : 'No pending tasks assigned.';
            $nextPlan = !empty($pendingLines) ? "Continue & close:\n" . implode("\n", array_slice($pendingLines, 0, 5)) : 'Plan next sprint tasks.';

            DB::table('daily_reports')->updateOrInsert(
                ['employee_id' => $e->id, 'report_date' => $date],
                [
                    'project_id' => $primaryProjId,
                    'task_id' => $primaryTaskId,
                    'work_completed' => $workCompleted,
                    'pending_work' => $pendingText,
                    'blockers' => null,
                    'next_day_plan' => $nextPlan,
                    'hours_spent' => $hoursSpent,
                    'status' => 'Submitted',
                    'updated_at' => now(),
                    'created_at' => $existing->created_at ?? now(),
                ]
            );
            $generated++;
        }

        return back()->with('success', "Auto-generated {$generated} daily report(s) for " . Carbon::parse($date)->format('d-m-Y') . '. Click any employee to open full details.');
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
        $events = DB::table('calendar_events')->orderBy('start_date')->get();
        $holidays = DB::table('public_holidays')->orderBy('holiday_date')->get();
        return view('modules.calendar', compact('events', 'holidays'));
    }

    public function reports()
    {
        return view('modules.reports');
    }

    public function notifications()
    {
        $notifications = DB::table('app_notifications')->orderByDesc('id')->get();
        return view('modules.notifications', compact('notifications'));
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

    public function profile()
    {
        $user = Auth::user();
        $employee = $user->employee();
        return view('modules.profile', compact('user', 'employee'));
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
