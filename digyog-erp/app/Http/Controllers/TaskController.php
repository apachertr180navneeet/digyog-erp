<?php

namespace App\Http\Controllers;

use App\Services\TaskDetailService;
use App\Support\CodeGenerator;
use App\Support\Notify;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    /**
     * Auto-recalculate Project Progress % from Completed Tasks / Total Tasks.
     */
    public static function syncProjectProgress(int $projectId): void
    {
        $total = DB::table('tasks')->where('project_id', $projectId)->count();
        $completed = DB::table('tasks')->where('project_id', $projectId)->where('status', 'Completed')->count();
        $pct = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        $proj = DB::table('projects')->where('id', $projectId)->first();
        if (!$proj) return;

        $status = $proj->status;
        if ($total > 0 && $pct === 100) {
            $status = 'Completed';
        } elseif ($pct > 0 && in_array($proj->status, ['Planning', 'Not Started', 'Completed'], true)) {
            $status = 'In Progress';
        } elseif ($total > 0 && $completed === 0 && DB::table('tasks')->where('project_id', $projectId)->where('status', 'In Progress')->exists() && in_array($proj->status, ['Planning', 'Not Started'], true)) {
            $status = 'In Progress';
        }

        DB::table('projects')->where('id', $projectId)->update([
            'progress_percent' => $pct,
            'status' => $status,
            'updated_at' => now(),
        ]);
    }

    /**
     * Auto-start/stop Time Tracker whenever a task enters or leaves "In Progress".
     */
    public static function syncTaskTimer(object $task, string $newStatus): void
    {
        $nowUtc = Carbon::now('UTC');
        $employeeId = $task->assignee_id ?: Auth::user()?->employee()?->id;

        if ($newStatus === 'In Progress') {
            if (!$employeeId) return;

            // Enforce single active timer per employee: stop any other running timer first
            $runningOthers = DB::table('time_entries')
                ->where('employee_id', $employeeId)
                ->where('is_running', true)
                ->where(function ($w) use ($task) {
                    $w->where('task_id', '!=', $task->id)->orWhereNull('task_id');
                })
                ->get();

            foreach ($runningOthers as $old) {
                $mins = max(1, (int) Carbon::parse($old->started_at)->diffInMinutes($nowUtc));
                DB::table('time_entries')->where('id', $old->id)->update([
                    'ended_at' => $nowUtc,
                    'duration_minutes' => $mins,
                    'is_running' => false,
                    'updated_at' => $nowUtc,
                ]);
                if ($old->task_id) {
                    DB::table('tasks')->where('id', $old->task_id)->increment('actual_hours', round($mins / 60, 2));
                }
            }

            // Start timer for this task if not already running
            $alreadyRunning = DB::table('time_entries')
                ->where('employee_id', $employeeId)
                ->where('task_id', $task->id)
                ->where('is_running', true)
                ->exists();

            if (!$alreadyRunning) {
                DB::table('time_entries')->insert([
                    'employee_id' => $employeeId,
                    'project_id' => $task->project_id,
                    'task_id' => $task->id,
                    'work_date' => $nowUtc->copy()->setTimezone('Asia/Kolkata')->toDateString(),
                    'started_at' => $nowUtc,
                    'duration_minutes' => 0,
                    'source' => 'Timer',
                    'is_running' => true,
                    'is_billable' => true,
                    'notes' => "Auto-started on {$task->code} (In Progress)",
                    'approval_status' => 'Pending',
                    'created_at' => $nowUtc,
                    'updated_at' => $nowUtc,
                ]);
            }
        } else {
            // Stop any running timer on this task & log hours onto task.actual_hours
            $runningForTask = DB::table('time_entries')
                ->where('task_id', $task->id)
                ->where('is_running', true)
                ->get();

            foreach ($runningForTask as $run) {
                $mins = max(1, (int) Carbon::parse($run->started_at)->diffInMinutes($nowUtc));
                DB::table('time_entries')->where('id', $run->id)->update([
                    'ended_at' => $nowUtc,
                    'duration_minutes' => $mins,
                    'is_running' => false,
                    'updated_at' => $nowUtc,
                ]);
                DB::table('tasks')->where('id', $task->id)->increment('actual_hours', round($mins / 60, 2));
            }
        }
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';
        $selectedAssigneeId = (!$isEmployee && $request->filled('assignee_id')) ? (int) $request->query('assignee_id') : null;
        $selectedCategoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;

        $base = DB::table('tasks');
        if ($isEmployee) {
            $employee ? $base->where('tasks.assignee_id', $employee->id) : $base->whereRaw('1 = 0');
        }
        if ($selectedAssigneeId) {
            $base->where('tasks.assignee_id', $selectedAssigneeId);
        }
        if ($selectedCategoryId) {
            $base->where('tasks.category_id', $selectedCategoryId);
        }

        $stats = [
            'total' => (clone $base)->count(),
            'in_progress' => (clone $base)->where('status', 'In Progress')->count(),
            'overdue' => (clone $base)->where('status', 'Overdue')->count(),
            'completed' => (clone $base)->where('status', 'Completed')->count(),
        ];

        $q = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->select(
                'tasks.*',
                'projects.code as project_code',
                'projects.name as project_name',
                'task_categories.name as category_name',
                'task_categories.color as category_color',
                'task_categories.duration_minutes as category_normal_mins',
                'task_categories.delay_minutes as category_delay_mins',
                'employees.avatar_color',
                DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as assignee_name")
            );

        if ($isEmployee) {
            $employee ? $q->where('tasks.assignee_id', $employee->id) : $q->whereRaw('1 = 0');
        }

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('tasks.code', 'like', "%$search%")
                  ->orWhere('tasks.title', 'like', "%$search%")
                  ->orWhere('projects.code', 'like', "%$search%");
            });
        }
        if ($pid = $request->query('project_id')) {
            $q->where('tasks.project_id', $pid);
        }
        if ($status = $request->query('status')) {
            $q->where('tasks.status', $status);
        }
        if ($priority = $request->query('priority')) {
            $q->where('tasks.priority', $priority);
        }

        $tasks = $q->orderByDesc('tasks.id')->get();
        TaskDetailService::attachDriveLinks('employee', $tasks);
        if ($isEmployee && $employee) {
            $assignedProjIds = DB::table('project_members')->where('employee_id', $employee->id)->pluck('project_id')
                ->merge(DB::table('projects')->where('manager_id', $employee->id)->pluck('id'))
                ->unique()->toArray();
            $projects = !empty($assignedProjIds)
                ? DB::table('projects')->whereIn('id', $assignedProjIds)->orderBy('name')->get()
                : collect();
        } else {
            $projects = DB::table('projects')->orderBy('name')->get();
        }
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $categories = DB::table('task_categories')->where('is_active', true)->orderBy('name')->get();
        $nextCode = CodeGenerator::next('tasks', 'code', 'TSK-', 3, 201);
        $runningTimers = DB::table('time_entries')
            ->where('is_running', true)
            ->whereNotNull('task_id')
            ->pluck('started_at', 'task_id')
            ->map(fn ($dt) => Carbon::parse($dt, 'UTC')->toIso8601String());

        return view('tasks.index', compact(
            'tasks',
            'stats',
            'projects',
            'employees',
            'categories',
            'nextCode',
            'runningTimers',
            'isEmployee',
            'selectedAssigneeId',
            'selectedCategoryId'
        ));
    }

    public function dailyReport(Request $request)
    {
        $user = Auth::user();
        $ownEmployee = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';

        $todayIst = Carbon::today('Asia/Kolkata');
        $rawDate = (string) $request->query('date', $todayIst->toDateString());
        try {
            $selectedCarbon = Carbon::createFromFormat('Y-m-d', $rawDate, 'Asia/Kolkata')->startOfDay();
        } catch (\Throwable $e) {
            $selectedCarbon = $todayIst->copy();
        }
        $selectedDate = $selectedCarbon->toDateString();
        $prevDate = $selectedCarbon->copy()->subDay()->toDateString();
        $nextDate = $selectedCarbon->copy()->addDay()->toDateString();
        $isToday = $selectedDate === $todayIst->toDateString();

        $dayStartUtc = $selectedCarbon->copy()->setTimezone('UTC')->toDateTimeString();
        $dayEndUtc = $selectedCarbon->copy()->endOfDay()->setTimezone('UTC')->toDateTimeString();

        $allEmployeesQuery = DB::table('employees')
            ->where('status', 'Active')
            ->orderBy('first_name')
            ->orderBy('last_name');
        if ($isEmployee) {
            $ownEmployee ? $allEmployeesQuery->where('id', $ownEmployee->id) : $allEmployeesQuery->whereRaw('1 = 0');
        }
        $allEmployees = $allEmployeesQuery->get();

        $selectedEmployeeId = (!$isEmployee && $request->filled('employee_id')) ? (int) $request->query('employee_id') : null;
        if ($selectedEmployeeId && !$allEmployees->contains('id', $selectedEmployeeId)) {
            $selectedEmployeeId = null;
        }

        $scopedEmployees = $selectedEmployeeId
            ? $allEmployees->where('id', $selectedEmployeeId)->values()
            : $allEmployees;
        $scopedEmpIds = $scopedEmployees->pluck('id')->all();

        $completedByEmp = collect();
        $assignedByEmp = collect();
        $inProgressCounts = collect();
        $trackedMinsByEmp = collect();

        if (!empty($scopedEmpIds)) {
            $completedByEmp = DB::table('tasks')
                ->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
                ->whereIn('tasks.assignee_id', $scopedEmpIds)
                ->where('tasks.status', 'Completed')
                ->whereRaw('COALESCE(tasks.completed_at, tasks.updated_at) BETWEEN ? AND ?', [$dayStartUtc, $dayEndUtc])
                ->select(
                    'tasks.id', 'tasks.code', 'tasks.title', 'tasks.assignee_id', 'tasks.priority',
                    'tasks.start_date', 'tasks.due_date', 'tasks.actual_hours', 'tasks.completed_at',
                    'tasks.created_at', 'tasks.updated_at',
                    'projects.code as project_code', 'projects.name as project_name',
                    'task_categories.name as category_name', 'task_categories.color as category_color'
                )
                ->orderByDesc(DB::raw('COALESCE(tasks.completed_at, tasks.updated_at)'))
                ->get()
                ->groupBy('assignee_id');

            $assignedByEmp = DB::table('tasks')
                ->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
                ->whereIn('tasks.assignee_id', $scopedEmpIds)
                ->where(function ($w) use ($selectedDate, $dayStartUtc, $dayEndUtc) {
                    $w->whereDate('tasks.start_date', $selectedDate)
                      ->orWhere(function ($w2) use ($dayStartUtc, $dayEndUtc) {
                          $w2->whereNull('tasks.start_date')
                             ->whereBetween('tasks.created_at', [$dayStartUtc, $dayEndUtc]);
                      });
                })
                ->select(
                    'tasks.id', 'tasks.code', 'tasks.title', 'tasks.assignee_id', 'tasks.priority',
                    'tasks.status', 'tasks.start_date', 'tasks.due_date', 'tasks.completed_at',
                    'tasks.created_at', 'tasks.updated_at',
                    'projects.code as project_code', 'projects.name as project_name',
                    'task_categories.name as category_name', 'task_categories.color as category_color'
                )
                ->orderByDesc('tasks.id')
                ->get()
                ->groupBy('assignee_id');

            $inProgressCounts = DB::table('tasks')
                ->whereIn('assignee_id', $scopedEmpIds)
                ->whereIn('status', ['In Progress', 'In Review', 'Testing'])
                ->selectRaw('assignee_id, COUNT(*) as cnt')
                ->groupBy('assignee_id')
                ->pluck('cnt', 'assignee_id');

            $trackedMinsByEmp = DB::table('time_entries')
                ->whereIn('employee_id', $scopedEmpIds)
                ->whereDate('work_date', $selectedDate)
                ->selectRaw('employee_id, COALESCE(SUM(duration_minutes), 0) as mins')
                ->groupBy('employee_id')
                ->pluck('mins', 'employee_id');
        }

        $rows = $scopedEmployees->map(function ($emp) use ($completedByEmp, $assignedByEmp, $inProgressCounts, $trackedMinsByEmp) {
            $completedTasks = $completedByEmp->get($emp->id, collect());
            $assignedTasks = $assignedByEmp->get($emp->id, collect());
            $completedCount = $completedTasks->count();
            $assignedCount = $assignedTasks->count();
            $activeCount = (int) ($inProgressCounts->get($emp->id, 0));
            $trackedMins = (int) ($trackedMinsByEmp->get($emp->id, 0));
            $rate = $assignedCount > 0 ? min(100, (int) round(($completedCount / $assignedCount) * 100)) : ($completedCount > 0 ? 100 : 0);

            return (object) [
                'employee' => $emp,
                'full_name' => trim($emp->first_name . ' ' . ($emp->last_name ?? '')),
                'assigned_count' => $assignedCount,
                'completed_count' => $completedCount,
                'active_count' => $activeCount,
                'tracked_minutes' => $trackedMins,
                'completion_rate' => $rate,
                'completed_tasks' => $completedTasks,
                'assigned_tasks' => $assignedTasks,
                'worked_today' => ($completedCount > 0 || $trackedMins > 0),
            ];
        })->sortBy([
            ['completed_count', 'desc'],
            ['tracked_minutes', 'desc'],
            ['assigned_count', 'desc'],
            ['full_name', 'asc'],
        ])->values();

        $totalAssigned = (int) $rows->sum('assigned_count');
        $totalCompleted = (int) $rows->sum('completed_count');
        $totalMinutes = (int) $rows->sum('tracked_minutes');
        $workedEmployees = (int) $rows->where('worked_today', true)->count();

        $stats = [
            'employees_total' => $rows->count(),
            'employees_worked' => $workedEmployees,
            'total_assigned' => $totalAssigned,
            'total_completed' => $totalCompleted,
            'total_minutes' => $totalMinutes,
            'completion_rate' => $totalAssigned > 0 ? min(100, (int) round(($totalCompleted / $totalAssigned) * 100)) : ($totalCompleted > 0 ? 100 : 0),
        ];

        return view('tasks.daily', compact(
            'rows',
            'stats',
            'allEmployees',
            'selectedEmployeeId',
            'selectedDate',
            'prevDate',
            'nextDate',
            'isToday',
            'isEmployee'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:tasks,code',
            'title' => 'required|string|max:200',
            'project_id' => 'required|exists:projects,id',
            'category_id' => 'nullable|exists:task_categories,id',
            'assignee_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string',
            'instructions' => 'nullable|string',
            'notes' => 'nullable|string',
            'task_type' => 'nullable|string|max:30',
            'priority' => 'required|string|max:20',
            'status' => 'required|string|max:30',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
            'est_hours' => 'nullable|integer|min:0|max:999',
            'est_mins' => 'nullable|integer|min:0|max:59',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url:http,https|max:500',
        ], [
            'drive_links.*.url' => 'Each Drive / Reference Link must be a valid http:// or https:// URL.',
        ]);
        $driveLinks = TaskDetailService::extractDriveLinks($request);
        unset($data['drive_links']);
        $data['estimated_hours'] = $this->resolveEstimatedHours($data);
        unset($data['est_hours'], $data['est_mins']);
        if (!Auth::user()->hasPermission('tasks.manage')) {
            $data['assignee_id'] = Auth::user()->employee()?->id ?? ($data['assignee_id'] ?? null);
        }
        $data['start_date'] = $data['start_date'] ?? now()->toDateString();
        $data['task_type'] = $data['task_type'] ?? 'Feature';
        $data['estimated_hours'] = $data['estimated_hours'] ?? 0;
        $data['completed_at'] = $data['status'] === 'Completed' ? now() : null;
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();

        $taskId = DB::table('tasks')->insertGetId($data);
        if (!empty($driveLinks)) {
            TaskDetailService::syncTaskDriveLinks('employee', (int) $taskId, (int) $data['project_id'], $driveLinks, Auth::id(), false);
        }
        self::syncProjectProgress((int) $data['project_id']);
        TaskDetailService::logActivity('employee', (int) $taskId, Auth::id(), 'Task Created', "Created task {$data['code']} — {$data['title']} ({$data['status']})");

        if (!empty($data['assignee_id'])) {
            $empUid = DB::table('employees')->where('id', $data['assignee_id'])->value('user_id');
            if ($empUid && (int) $empUid !== (int) Auth::id()) {
                Notify::user(
                    (int) $empUid,
                    'Task Assigned',
                    "New Task Assigned: {$data['code']} — {$data['title']}",
                    'Priority: ' . $data['priority'] . (!empty($data['due_date']) ? ' • Due: ' . Carbon::parse($data['due_date'])->format('d-m-Y') : ''),
                    route('tasks.index')
                );
            }
        }

        return back()->with('success', 'Task created! Project progress updated automatically.');
    }

    public function update(Request $request, int $id)
    {
        $oldTask = DB::table('tasks')->where('id', $id)->firstOrFail();
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:tasks,code,' . $id,
            'title' => 'required|string|max:200',
            'project_id' => 'required|exists:projects,id',
            'category_id' => 'nullable|exists:task_categories,id',
            'assignee_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string',
            'priority' => 'required|string|max:20',
            'status' => 'required|string|max:30',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
            'est_hours' => 'nullable|integer|min:0|max:999',
            'est_mins' => 'nullable|integer|min:0|max:59',
            'drive_links' => 'nullable|array',
            'drive_links.*' => 'nullable|url:http,https|max:500',
        ], [
            'drive_links.*.url' => 'Each Drive / Reference Link must be a valid http:// or https:// URL.',
        ]);
        $hasDriveLinksField = $request->has('drive_links') || $request->has('drive_link');
        $driveLinks = TaskDetailService::extractDriveLinks($request);
        unset($data['drive_links']);
        $data['estimated_hours'] = $this->resolveEstimatedHours($data);
        unset($data['est_hours'], $data['est_mins']);
        if ($data['status'] === 'Completed') {
            $data['completed_at'] = ($oldTask->status === 'Completed' && !empty($oldTask->completed_at))
                ? $oldTask->completed_at
                : now();
        } else {
            $data['completed_at'] = null;
        }
        $data['updated_at'] = now();

        DB::table('tasks')->where('id', $id)->update($data);
        if ($hasDriveLinksField) {
            TaskDetailService::syncTaskDriveLinks('employee', $id, (int) $data['project_id'], $driveLinks, Auth::id(), true);
        } elseif ((int) $data['project_id'] !== (int) $oldTask->project_id && \Illuminate\Support\Facades\Schema::hasTable('task_resource_links')) {
            DB::table('task_resource_links')
                ->where('task_scope', 'employee')
                ->where('task_id', $id)
                ->update(['project_id' => (int) $data['project_id'], 'updated_at' => now()]);
        }
        self::syncProjectProgress((int) $oldTask->project_id);
        if ((int) $data['project_id'] !== (int) $oldTask->project_id) {
            self::syncProjectProgress((int) $data['project_id']);
        }
        $actDesc = $oldTask->status !== $data['status']
            ? "Updated task and changed status from {$oldTask->status} → {$data['status']}"
            : 'Updated task details.';
        TaskDetailService::logActivity('employee', $id, Auth::id(), 'Task Updated', $actDesc);

        if (!empty($data['assignee_id']) && (int) $data['assignee_id'] !== (int) $oldTask->assignee_id) {
            $empUid = DB::table('employees')->where('id', $data['assignee_id'])->value('user_id');
            if ($empUid && (int) $empUid !== (int) Auth::id()) {
                Notify::user(
                    (int) $empUid,
                    'Task Assigned',
                    "Task Assigned: {$data['code']} — {$data['title']}",
                    'Priority: ' . $data['priority'],
                    route('tasks.index')
                );
            }
        }

        return back()->with('success', 'Task updated! Timer & project progress synced.');
    }

    public function destroy(Request $request, int $id)
    {
        $task = DB::table('tasks')->where('id', $id)->firstOrFail();
        $projectId = (int) $task->project_id;
        DB::table('tasks')->where('id', $id)->delete();
        self::syncProjectProgress($projectId);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Task deleted & project progress recalculated.']);
        }
        return back()->with('success', 'Task deleted & project progress recalculated.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $status = $request->validate(['status' => 'required|string|max:40'])['status'];
        $task = DB::table('tasks')->where('id', $id)->firstOrFail();

        $completedAt = $status === 'Completed'
            ? (($task->status === 'Completed' && !empty($task->completed_at)) ? $task->completed_at : now())
            : null;

        DB::table('tasks')->where('id', $id)->update([
            'status' => $status,
            'completed_at' => $completedAt,
            'updated_at' => now(),
        ]);
        self::syncProjectProgress((int) $task->project_id);
        TaskDetailService::logActivity('employee', $id, Auth::id(), 'Status Changed', "Changed status from {$task->status} → {$status}");

        $actorName = Auth::user()->name ?? 'User';
        Notify::admins(
            'Task Status',
            "Task {$task->code} → {$status}",
            "{$actorName} changed status of \"{$task->title}\" to {$status}.",
            route('tasks.index'),
            (int) Auth::id()
        );
        if ($task->assignee_id) {
            $empUid = DB::table('employees')->where('id', $task->assignee_id)->value('user_id');
            if ($empUid && (int) $empUid !== (int) Auth::id()) {
                Notify::user(
                    (int) $empUid,
                    'Task Status',
                    "Task {$task->code} → {$status}",
                    "{$actorName} updated status of \"{$task->title}\" to {$status}.",
                    route('tasks.index')
                );
            }
        }

        if ($request->expectsJson()) {
            $pct = DB::table('projects')->where('id', $task->project_id)->value('progress_percent');
            return response()->json([
                'ok' => true,
                'status' => $status,
                'project_progress' => $pct,
                'message' => "Task {$task->code} → {$status}.",
            ]);
        }

        return back()->with('success', "Task {$task->code} → {$status}.");
    }

    public function carryForward(Request $request, int $id)
    {
        $data = $request->validate([
            'revised_due_date' => 'required|date',
            'reason' => 'nullable|string|max:300',
        ]);
        $task = DB::table('tasks')->where('id', $id)->firstOrFail();

        DB::transaction(function () use ($task, $data) {
            DB::table('task_carry_forwards')->insert([
                'task_id' => $task->id,
                'previous_due_date' => $task->due_date,
                'revised_due_date' => $data['revised_due_date'],
                'reason' => $data['reason'] ?? 'Carried forward to next-day plan',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('tasks')->where('id', $task->id)->update([
                'due_date' => $data['revised_due_date'],
                'carry_forward_count' => $task->carry_forward_count + 1,
                'status' => $task->status === 'Overdue' ? 'In Progress' : $task->status,
                'updated_at' => now(),
            ]);
        });

        self::syncProjectProgress((int) $task->project_id);
        return back()->with('success', "Task {$task->code} carried forward (ID preserved, count incremented).");
    }

    private function resolveEstimatedHours(array $data): float
    {
        $hasH = isset($data['est_hours']) && $data['est_hours'] !== '';
        $hasM = isset($data['est_mins']) && $data['est_mins'] !== '';
        if ($hasH || $hasM) {
            return round((int) ($data['est_hours'] ?? 0) + ((int) ($data['est_mins'] ?? 0) / 60), 2);
        }
        return (float) ($data['estimated_hours'] ?? 0);
    }
}
