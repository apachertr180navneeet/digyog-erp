<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeamController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $employee = $user->employee();
        $isAdmin = $user->roleSlug() === 'admin';

        $q = DB::table('teams')
            ->leftJoin('departments', 'teams.department_id', '=', 'departments.id')
            ->leftJoin('employees', 'teams.leader_id', '=', 'employees.id')
            ->select(
                'teams.*',
                'departments.name as dept_name',
                DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as lead_name"),
                DB::raw('(SELECT COUNT(*) FROM team_members WHERE team_members.team_id = teams.id) as members_count'),
                DB::raw('(SELECT COUNT(*) FROM project_teams WHERE project_teams.team_id = teams.id) as projects_count'),
                DB::raw('(SELECT COUNT(*) FROM tasks WHERE tasks.team_id = teams.id) as tasks_count')
            );

        if (!$isAdmin) {
            if (!$employee) {
                $q->whereRaw('1 = 0');
            } else {
                $teamIds = DB::table('team_members')->where('employee_id', $employee->id)->pluck('team_id')
                    ->merge(DB::table('teams')->where('leader_id', $employee->id)->pluck('id'))
                    ->unique()->toArray();
                empty($teamIds) ? $q->whereRaw('1 = 0') : $q->whereIn('teams.id', $teamIds);
            }
        }

        $teams = $q->orderByDesc('teams.id')->get();

        // Fetch assigned project codes & member initials per team
        $teamProjects = DB::table('project_teams')
            ->join('projects', 'project_teams.project_id', '=', 'projects.id')
            ->select('project_teams.team_id', 'projects.code', 'projects.name')
            ->get()
            ->groupBy('team_id');

        $teamMembers = DB::table('team_members')
            ->join('employees', 'team_members.employee_id', '=', 'employees.id')
            ->select('team_members.team_id', 'employees.first_name', 'employees.last_name', 'employees.avatar_color')
            ->get()
            ->groupBy('team_id');

        $departments = DB::table('departments')->where('is_active', true)->orderBy('name')->get();
        $employees = DB::table('employees')->where('status', 'Active')->orderBy('first_name')->get();
        $nextCode = 'TM-' . str_pad(DB::table('teams')->count() + 1, 2, '0', STR_PAD_LEFT);

        return view('teams.index', compact('teams', 'teamProjects', 'teamMembers', 'departments', 'employees', 'nextCode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:teams,code',
            'name' => 'required|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'leader_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string|max:500',
        ]);

        $id = DB::table('teams')->insertGetId([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'department_id' => $data['department_id'] ?? null,
            'leader_id' => $data['leader_id'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Auto-add Team Leader to team_members
        if (!empty($data['leader_id'])) {
            DB::table('team_members')->updateOrInsert(
                ['team_id' => $id, 'employee_id' => $data['leader_id']],
                ['role_in_team' => 'Team Leader', 'created_at' => now(), 'updated_at' => now()]
            );
        }

        return redirect()->route('teams.show', $id)->with('success', 'Team created! Now assign employees and projects.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:teams,code,' . $id,
            'name' => 'required|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'leader_id' => 'nullable|exists:employees,id',
            'description' => 'nullable|string|max:500',
        ]);

        DB::table('teams')->where('id', $id)->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'department_id' => $data['department_id'] ?? null,
            'leader_id' => $data['leader_id'] ?? null,
            'description' => $data['description'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Team updated successfully!');
    }

    public function toggleStatus(int $id)
    {
        $team = DB::table('teams')->where('id', $id)->firstOrFail();
        $next = !$team->is_active;
        DB::table('teams')->where('id', $id)->update(['is_active' => $next, 'updated_at' => now()]);
        return back()->with('success', $team->name . ' marked as ' . ($next ? 'Active' : 'Inactive') . '.');
    }

    public function destroy(int $id)
    {
        DB::table('teams')->where('id', $id)->delete();
        return redirect()->route('teams.index')->with('success', 'Team deleted.');
    }

    public function show(int $id)
    {
        $team = DB::table('teams')
            ->leftJoin('departments', 'teams.department_id', '=', 'departments.id')
            ->leftJoin('employees', 'teams.leader_id', '=', 'employees.id')
            ->where('teams.id', $id)
            ->select(
                'teams.*',
                'departments.name as dept_name',
                DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as lead_name")
            )
            ->firstOrFail();

        $members = DB::table('team_members')
            ->join('employees', 'team_members.employee_id', '=', 'employees.id')
            ->leftJoin('designations', 'employees.designation_id', '=', 'designations.id')
            ->where('team_members.team_id', $id)
            ->select('team_members.*', 'employees.employee_code', 'employees.first_name', 'employees.last_name', 'employees.avatar_color', 'designations.title as designation_title')
            ->orderBy('employees.first_name')
            ->get();

        $projects = DB::table('project_teams')
            ->join('projects', 'project_teams.project_id', '=', 'projects.id')
            ->where('project_teams.team_id', $id)
            ->select('project_teams.id as pivot_id', 'projects.*')
            ->orderBy('projects.name')
            ->get();

        $availableEmployees = DB::table('employees')
            ->where('status', 'Active')
            ->whereNotIn('id', $members->pluck('employee_id')->toArray() ?: [0])
            ->orderBy('first_name')
            ->get();

        $availableProjects = DB::table('projects')
            ->whereNotIn('id', $projects->pluck('id')->toArray() ?: [0])
            ->orderBy('name')
            ->get();

        $tasks = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
            ->where('tasks.team_id', $id)
            ->select('tasks.*', 'projects.code as project_code', DB::raw("CONCAT(employees.first_name,' ',employees.last_name) as assignee_name"))
            ->orderByDesc('tasks.id')
            ->get();

        return view('teams.show', compact('team', 'members', 'projects', 'availableEmployees', 'availableProjects', 'tasks'));
    }

    public function addMember(Request $request, int $id)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'role_in_team' => 'nullable|string|max:50',
        ]);

        DB::table('team_members')->updateOrInsert(
            ['team_id' => $id, 'employee_id' => $data['employee_id']],
            ['role_in_team' => $data['role_in_team'] ?: 'Member', 'created_at' => now(), 'updated_at' => now()]
        );

        return back()->with('success', 'Employee added to team!');
    }

    public function removeMember(int $id, int $employeeId)
    {
        DB::table('team_members')->where('team_id', $id)->where('employee_id', $employeeId)->delete();
        return back()->with('success', 'Employee removed from team.');
    }

    public function assignProject(Request $request, int $id)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
        ]);

        DB::table('project_teams')->updateOrInsert(
            ['team_id' => $id, 'project_id' => $data['project_id']],
            ['created_at' => now(), 'updated_at' => now()]
        );

        return back()->with('success', 'Project assigned to team!');
    }

    public function removeProject(int $id, int $projectId)
    {
        DB::table('project_teams')->where('team_id', $id)->where('project_id', $projectId)->delete();
        return back()->with('success', 'Project removed from team.');
    }
}
