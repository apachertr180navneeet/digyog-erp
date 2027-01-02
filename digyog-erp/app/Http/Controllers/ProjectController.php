<?php

namespace App\Http\Controllers;

use App\Support\CodeGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $employee = $user->employee();
        $isAdmin = $user->roleSlug() === 'admin';

        $q = DB::table('projects')
            ->leftJoin('employees', 'projects.manager_id', '=', 'employees.id')
            ->select(
                'projects.*',
                DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as manager_name"),
                DB::raw('(SELECT COUNT(*) FROM tasks WHERE tasks.project_id = projects.id) as tasks_count')
            );

        // Admin sees ALL projects; Employee, Team Leader & other roles see only their assigned projects
        if (!$isAdmin) {
            if (!$employee) {
                $q->whereRaw('1 = 0');
            } else {
                $projIds = DB::table('project_members')->where('employee_id', $employee->id)->pluck('project_id')
                    ->merge(DB::table('projects')->where('manager_id', $employee->id)->pluck('id'))
                    ->unique()->toArray();

                if (empty($projIds)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('projects.id', $projIds);
                }
            }
        }

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('projects.code', 'like', "%$search%")
                  ->orWhere('projects.name', 'like', "%$search%")
                  ->orWhere('projects.client_name', 'like', "%$search%")
                  ->orWhere('projects.tech_stack', 'like', "%$search%");
            });
        }
        if ($status = $request->query('status')) {
            $q->where('projects.status', $status);
        }
        if ($priority = $request->query('priority')) {
            $q->where('projects.priority', $priority);
        }

        $projects = $q->orderByDesc('projects.id')->get();
        $projectMembers = DB::table('project_members')
            ->join('employees', 'project_members.employee_id', '=', 'employees.id')
            ->select('project_members.project_id', 'employees.id as employee_id', 'employees.first_name', 'employees.last_name', 'employees.avatar_color')
            ->get()
            ->groupBy('project_id');

        $projectIds = $projects->pluck('id')->all();
        $projectTasksByProject = collect();
        $projectCategoryCounts = collect();

        if (!empty($projectIds)) {
            $allProjectTasks = DB::table('tasks')
                ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
                ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
                ->whereIn('tasks.project_id', $projectIds)
                ->select(
                    'tasks.id',
                    'tasks.project_id',
                    'tasks.category_id',
                    'tasks.code',
                    'tasks.title',
                    'tasks.priority',
                    'tasks.status',
                    'tasks.start_date',
                    'tasks.due_date',
                    'tasks.completed_at',
                    'tasks.created_at',
                    'tasks.updated_at',
                    'task_categories.name as category_name',
                    'task_categories.color as category_color',
                    DB::raw("TRIM(CONCAT(COALESCE(employees.first_name,''),' ',COALESCE(employees.last_name,''))) as assignee_name")
                )
                ->orderByDesc('tasks.id')
                ->get();

            \App\Services\TaskDetailService::attachDriveLinks('employee', $allProjectTasks);
            $projectTasksByProject = $allProjectTasks->groupBy('project_id');
            $projectCategoryCounts = $projectTasksByProject->map(function ($tasks) {
                return $tasks->groupBy(fn ($t) => $t->category_name ?: 'Uncategorized')
                    ->map(function ($group, $catName) {
                        $first = $group->first();
                        return (object) [
                            'name' => $catName,
                            'color' => $first->category_color ?: '#64748B',
                            'total' => $group->count(),
                            'completed' => $group->where('status', 'Completed')->count(),
                        ];
                    })
                    ->sortByDesc('total')
                    ->values();
            });
        }

        $stats = [
            'total' => $isAdmin ? DB::table('projects')->count() : $projects->count(),
            'in_progress' => $isAdmin ? DB::table('projects')->where('status', 'In Progress')->count() : $projects->where('status', 'In Progress')->count(),
            'completed' => $isAdmin ? DB::table('projects')->where('status', 'Completed')->count() : $projects->where('status', 'Completed')->count(),
            'budget' => $isAdmin ? DB::table('projects')->sum('budget') : $projects->sum('budget'),
        ];

        return view('projects.index', compact('projects', 'projectMembers', 'projectTasksByProject', 'projectCategoryCounts', 'stats'));
    }

    public function create()
    {
        $adminUser = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where('roles.slug', 'admin')
            ->select('users.id', 'users.name')
            ->first();
        $adminEmployeeId = $adminUser
            ? DB::table('employees')->where('user_id', $adminUser->id)->value('id')
            : null;
        $adminLabel = ($adminUser->name ?? 'Admin') . ' (Admin)';
        $nextCode = CodeGenerator::next('projects', 'code', 'PRJ-', 3, 101);
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $assignedMemberIds = [];
        return view('projects.create', compact('nextCode', 'adminEmployeeId', 'adminLabel', 'employees', 'assignedMemberIds'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:projects,code',
            'name' => 'required|string|max:180',
            'client_name' => 'nullable|string|max:180',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'priority' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:30',
            'progress_percent' => 'nullable|integer|min:0|max:100',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'tech_stack' => 'nullable|string|max:255',
            'drive_link' => 'nullable|url|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'team_members' => 'nullable|array',
            'team_members.*' => 'integer|exists:employees,id',
        ]);

        $teamMembers = $data['team_members'] ?? [];
        unset($data['image'], $data['team_members']);
        $data['client_name'] = trim((string) ($data['client_name'] ?? ''));
        $data['start_date'] = $data['start_date'] ?? now()->toDateString();
        $data['priority'] = $data['priority'] ?? 'Medium';
        $data['status'] = $data['status'] ?? 'Planning';
        $data['image_path'] = $this->uploadImage($request, 'projects');
        $data['progress_percent'] = $data['progress_percent'] ?? 0;
        $data['estimated_hours'] = $data['estimated_hours'] ?? 0;
        $data['actual_hours'] = $data['actual_hours'] ?? 0;
        $data['budget'] = $data['budget'] ?? 0;
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::transaction(function () use ($data, $teamMembers) {
            $projectId = DB::table('projects')->insertGetId($data);
            $this->syncProjectMembers($projectId, $teamMembers);
        });
        return redirect()->route('projects.index')->with('success', 'Project created successfully!');
    }

    public function edit(int $id)
    {
        $project = DB::table('projects')->where('id', $id)->firstOrFail();
        $adminUser = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where('roles.slug', 'admin')
            ->select('users.id', 'users.name')
            ->first();
        $adminEmployeeId = $adminUser
            ? DB::table('employees')->where('user_id', $adminUser->id)->value('id')
            : null;
        $adminLabel = ($adminUser->name ?? 'Admin') . ' (Admin)';
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $assignedMemberIds = DB::table('project_members')->where('project_id', $id)->pluck('employee_id')->toArray();
        return view('projects.edit', compact('project', 'adminEmployeeId', 'adminLabel', 'employees', 'assignedMemberIds'));
    }

    public function update(Request $request, int $id)
    {
        $project = DB::table('projects')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'code' => 'required|string|max:20|unique:projects,code,' . $id,
            'name' => 'required|string|max:180',
            'client_name' => 'nullable|string|max:180',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:employees,id',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'priority' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:30',
            'progress_percent' => 'nullable|integer|min:0|max:100',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'tech_stack' => 'nullable|string|max:255',
            'drive_link' => 'nullable|url|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'team_members' => 'nullable|array',
            'team_members.*' => 'integer|exists:employees,id',
        ]);

        $teamMembers = $data['team_members'] ?? [];
        unset($data['image'], $data['team_members']);
        $data['client_name'] = trim((string) ($data['client_name'] ?? ''));
        $data['start_date'] = $data['start_date'] ?? ($project->start_date ?? now()->toDateString());
        $data['priority'] = $data['priority'] ?? 'Medium';
        $data['status'] = $data['status'] ?? 'Planning';
        $data['image_path'] = $this->uploadImage($request, 'projects', $project->image_path ?? null);
        $data['progress_percent'] = $data['progress_percent'] ?? 0;
        $data['estimated_hours'] = $data['estimated_hours'] ?? 0;
        $data['actual_hours'] = $data['actual_hours'] ?? 0;
        $data['budget'] = $data['budget'] ?? 0;
        $data['updated_at'] = now();

        DB::transaction(function () use ($id, $data, $teamMembers) {
            DB::table('projects')->where('id', $id)->update($data);
            $this->syncProjectMembers($id, $teamMembers);
        });
        return redirect()->route('projects.index')->with('success', 'Project updated successfully!');
    }

    public function destroy(Request $request, int $id)
    {
        $project = DB::table('projects')->where('id', $id)->firstOrFail();
        if (!empty($project->image_path) && file_exists(public_path($project->image_path))) {
            @unlink(public_path($project->image_path));
        }
        DB::table('projects')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Project deleted.']);
        }
        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    private function uploadImage(Request $request, string $folder, ?string $oldPath = null): ?string
    {
        if (!$request->hasFile('image')) {
            return $oldPath;
        }
        $dir = public_path("uploads/{$folder}");
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if ($oldPath && file_exists(public_path($oldPath))) {
            @unlink(public_path($oldPath));
        }
        $file = $request->file('image');
        $filename = uniqid($folder . '_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);
        return "uploads/{$folder}/{$filename}";
    }

    private function syncProjectMembers(int $projectId, array $employeeIds): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $employeeIds)));
        DB::table('project_members')->where('project_id', $projectId)->delete();
        $now = now();
        foreach ($uniqueIds as $eid) {
            DB::table('project_members')->insert([
                'project_id' => $projectId,
                'employee_id' => $eid,
                'role_on_project' => 'Contributor',
                'allocation_percent' => 100,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
