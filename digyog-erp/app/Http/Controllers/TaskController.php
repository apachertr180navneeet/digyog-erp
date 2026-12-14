<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function index()
    {
        $tasks = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('teams', 'tasks.team_id', '=', 'teams.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->select('tasks.*', 'projects.code as project_code', 'projects.name as project_name',
                'teams.name as team_name', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as assignee_name"))
            ->orderByDesc('tasks.id')->get();
        $projects = DB::table('projects')->orderBy('name')->get();
        $teams = DB::table('teams')->orderBy('name')->get();
        $employees = DB::table('employees')->orderBy('first_name')->get();
        return view('tasks.index', compact('tasks', 'projects', 'teams', 'employees'));
    }

    public function kanban()
    {
        $columns = ['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed'];
        $tasks = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->select('tasks.*', 'projects.code as project_code', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as assignee_name"))
            ->get()
            ->groupBy('status');
        return view('tasks.kanban', compact('columns', 'tasks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|unique:tasks,code',
            'title' => 'required|string|max:200',
            'project_id' => 'required|exists:projects,id',
            'team_id' => 'nullable|exists:teams,id',
            'assignee_id' => 'nullable|exists:employees,id',
            'priority' => 'required|string',
            'status' => 'required|string',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric',
        ]);
        $data['created_by'] = Auth::id();
        $data['created_at'] = now();
        $data['updated_at'] = now();
        DB::table('tasks')->insert($data);
        return back()->with('success', 'Task created successfully!');
    }

    public function updateStatus(Request $request, int $id)
    {
        $status = $request->validate(['status' => 'required|string|max:40'])['status'];
        DB::table('tasks')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        return response()->json(['ok' => true, 'status' => $status]);
    }

    public function carryForward(Request $request, int $id)
    {
        // FINAL RULE: Never duplicate the original task! Keep exact Task ID & increment count.
        $data = $request->validate([
            'revised_due_date' => 'required|date',
            'reason' => 'nullable|string',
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
