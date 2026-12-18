<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user->hasRole('freelancer')) {
            return redirect()->route('freelancer.portal');
        }

        $today = Carbon::today('Asia/Kolkata')->toDateString();
        $employee = $user->employee();

        $stats = [
            'employees' => DB::table('employees')->count(),
            'present_today' => DB::table('attendance_days')->where('attendance_date', $today)->whereIn('status', ['Present', 'Late'])->count(),
            'on_leave' => DB::table('employees')->where('status', 'On Leave')->count(),
            'active_projects' => DB::table('projects')->where('status', 'In Progress')->count(),
            'completed_projects' => DB::table('projects')->where('status', 'Completed')->count(),
            'total_tasks' => DB::table('tasks')->count(),
            'pending_tasks' => DB::table('tasks')->whereNotIn('status', ['Completed', 'On Hold'])->count(),
            'overdue_tasks' => DB::table('tasks')->where('status', 'Overdue')->count(),
            'pending_leaves' => DB::table('leave_requests')->whereIn('stage', ['Manager Pending', 'HR Pending'])->count(),
            'payroll_net' => DB::table('payroll_runs')->orderByDesc('id')->value('total_net') ?? 0,
        ];

        $teams = DB::table('teams')
            ->leftJoin('employees', 'teams.leader_id', '=', 'employees.id')
            ->select('teams.*', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as lead_name"))
            ->get();

        $projects = DB::table('projects')->orderByDesc('id')->limit(6)->get();
        $pendingLeaves = DB::table('leave_requests')
            ->join('employees', 'leave_requests.employee_id', '=', 'employees.id')
            ->join('leave_types', 'leave_requests.leave_type_id', '=', 'leave_types.id')
            ->whereIn('leave_requests.stage', ['Manager Pending', 'HR Pending'])
            ->select('leave_requests.*', 'employees.first_name', 'employees.last_name', 'employees.employee_code', 'leave_types.name as leave_type_name')
            ->orderByDesc('leave_requests.id')
            ->get();

        $myTasks = $employee
            ? DB::table('tasks')->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->where('tasks.assignee_id', $employee->id)
                ->select('tasks.*', 'projects.code as project_code')->get()
            : collect();

        $activeSession = $employee
            ? DB::table('attendance_sessions')->where('employee_id', $employee->id)->whereNull('checked_out_at')->latest()->first()
            : null;
        $activeBreak = $activeSession
            ? DB::table('attendance_breaks')->where('attendance_session_id', $activeSession->id)->whereNull('ended_at')->latest()->first()
            : null;

        $runningTimers = DB::table('time_entries')
            ->where('is_running', true)
            ->whereNotNull('task_id')
            ->pluck('started_at', 'task_id')
            ->map(fn ($dt) => Carbon::parse($dt, 'UTC')->toIso8601String());

        return view('dashboard.index', compact('stats', 'teams', 'projects', 'pendingLeaves', 'myTasks', 'runningTimers', 'employee', 'activeSession', 'activeBreak'));
    }
}
