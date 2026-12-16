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
        $stats = [
            'total' => $isAdmin ? DB::table('projects')->count() : $projects->count(),
            'in_progress' => $isAdmin ? DB::table('projects')->where('status', 'In Progress')->count() : $projects->where('status', 'In Progress')->count(),
            'completed' => $isAdmin ? DB::table('projects')->where('status', 'Completed')->count() : $projects->where('status', 'Completed')->count(),
            'budget' => $isAdmin ? DB::table('projects')->sum('budget') : $projects->sum('budget'),
        ];

        return view('projects.index', compact('projects', 'stats'));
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
        return view('projects.create', compact('nextCode', 'adminEmployeeId', 'adminLabel'));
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
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'priority' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:30',
            'progress_percent' => 'nullable|integer|min:0|max:100',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'tech_stack' => 'nullable|string|max:255',
            'drive_link' => 'nullable|url|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        unset($data['image']);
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

        DB::table('projects')->insert($data);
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
        return view('projects.edit', compact('project', 'adminEmployeeId', 'adminLabel'));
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
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'priority' => 'nullable|string|max:20',
            'status' => 'nullable|string|max:30',
            'progress_percent' => 'nullable|integer|min:0|max:100',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'tech_stack' => 'nullable|string|max:255',
            'drive_link' => 'nullable|url|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        unset($data['image']);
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

        DB::table('projects')->where('id', $id)->update($data);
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
}
