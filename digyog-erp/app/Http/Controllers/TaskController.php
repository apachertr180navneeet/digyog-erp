<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user->employee();
        $isEmployee = $user->roleSlug() === 'employee';

        $base = DB::table('tasks');
        if ($isEmployee) {
            if ($employee) {
                $base->where('tasks.assignee_id', $employee->id);
            } else {
                $base->whereRaw('1 = 0');
            }
        }

        $stats = [
            'total' => (clone $base)->count(),
            'in_progress' => (clone $base)->where('status', 'In Progress')->count(),
            'overdue' => (clone $base)->where('status', 'Overdue')->count(),
            'completed' => (clone $base)->where('status', 'Completed')->count(),
        ];

        $q = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->select(
                'tasks.*',
                'projects.code as project_code',
                'projects.name as project_name',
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
        $projects = DB::table('projects')->orderBy('name')->get();
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $nextCode = 'TSK-' . (200 + DB::table('tasks')->count() + 1);

        return view('tasks.index', compact('tasks', 'stats', 'projects', 'employees', 'nextCode'));
    }

    public function kanban()
    {
        $user = Auth::user();
        $employee = $user->employee();
        $columns = ['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed'];
        $q = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->select('tasks.*', 'projects.code as project_code', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as assignee_name"));

        if ($user->roleSlug() === 'employee' && $employee) {
            $q->where('tasks.assignee_id', $employee->id);
        }

        $tasks = $q->get()->groupBy('status');
        return view('tasks.kanban', compact('columns', 'tasks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:tasks,code',
            'title' => 'required|string|max:200',
            'project_id' => 'required|exists:projects,id',
            'assignee_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string',
            'task_type' => 'nullable|string|max:30',
            'priority' => 'required|string|max:20',
            'status' => 'required|string|max:30',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
        ]);
        $data['task_type'] = $data['task_type'] ?? 'Feature';
        $data['estimated_hours'] = $data['estimated_hours'] ?? 0;
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();
        DB::table('tasks')->insert($data);
        return back()->with('success', 'Task created successfully!');
    }

    public function update(Request $request, int $id)
    {
        DB::table('tasks')->where('id', $id)->firstOrFail();
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:tasks,code,' . $id,
            'title' => 'required|string|max:200',
            'project_id' => 'required|exists:projects,id',
            'assignee_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string',
            'priority' => 'required|string|max:20',
            'status' => 'required|string|max:30',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
        ]);
        $data['estimated_hours'] = $data['estimated_hours'] ?? 0;
        $data['updated_at'] = now();
        DB::table('tasks')->where('id', $id)->update($data);
        return back()->with('success', 'Task updated successfully!');
    }

    public function destroy(int $id)
    {
        DB::table('tasks')->where('id', $id)->delete();
        return back()->with('success', 'Task deleted.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $status = $request->validate(['status' => 'required|string|max:40'])['status'];
        DB::table('tasks')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $status]);
        }
        return back()->with('success', "Task status updated to {$status}.");
    }

    public function carryForward(Request $request, int $id)
    {
        // FINAL RULE: Never duplicate the original task! Keep exact Task ID & increment count.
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

        return back()->with('success', "Task {$task->code} carried forward (ID preserved, count incremented).");
    }
}
