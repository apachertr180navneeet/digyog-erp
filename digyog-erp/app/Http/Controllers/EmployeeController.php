<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $q = DB::table('employees')
            ->leftJoin('users', 'employees.user_id', '=', 'users.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->leftJoin('designations', 'employees.designation_id', '=', 'designations.id')
            ->select('employees.*', 'users.email', 'departments.name as department_name', 'designations.title as designation_title');

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('employees.employee_code', 'like', "%$search%")
                  ->orWhere('employees.first_name', 'like', "%$search%")
                  ->orWhere('employees.last_name', 'like', "%$search%")
                  ->orWhere('users.email', 'like', "%$search%");
            });
        }
        $employees = $q->orderBy('employees.id')->get();
        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        $departments = DB::table('departments')->orderBy('name')->get();
        $designations = DB::table('designations')->orderBy('title')->get();
        $roles = DB::table('roles')->orderBy('id')->get();
        $managers = DB::table('employees')->orderBy('first_name')->get();
        $nextCode = 'DYG-' . str_pad(DB::table('employees')->count() + 1, 3, '0', STR_PAD_LEFT);
        return view('employees.create', compact('departments', 'designations', 'roles', 'managers', 'nextCode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_code' => 'required|unique:employees,employee_code',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'joining_date' => 'required|date',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'role_id' => 'nullable|exists:roles,id',
            'monthly_salary' => 'required|numeric|min:0',
            'skills' => 'nullable|string',
        ]);

        DB::transaction(function () use ($data) {
            $uid = DB::table('users')->insertGetId([
                'role_id' => $data['role_id'] ?? DB::table('roles')->where('slug', 'employee')->value('id'),
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'email' => $data['email'],
                'password' => Hash::make('password'),
                'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $colors = ['#2563EB', '#7C3AED', '#0891B2', '#16A34A', '#D97706', '#DB2777'];
            $eid = DB::table('employees')->insertGetId([
                'user_id' => $uid,
                'employee_code' => $data['employee_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'] ?? null,
                'joining_date' => $data['joining_date'],
                'department_id' => $data['department_id'] ?? null,
                'designation_id' => $data['designation_id'] ?? null,
                'monthly_salary' => $data['monthly_salary'],
                'skills' => $data['skills'] ?? null,
                'avatar_color' => $colors[array_rand($colors)],
                'status' => 'Active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (DB::table('leave_types')->where('annual_quota', '>', 0)->get() as $lt) {
                DB::table('leave_balances')->insert([
                    'employee_id' => $eid, 'leave_type_id' => $lt->id, 'year' => now()->year,
                    'allocated' => $lt->annual_quota, 'used' => 0, 'available' => $lt->annual_quota,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('employees.index')->with('success', 'Employee added successfully to MySQL digiyogerp (default password: password).');
    }

    public function show(int $id)
    {
        $employee = DB::table('employees')
            ->leftJoin('users', 'employees.user_id', '=', 'users.id')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->leftJoin('designations', 'employees.designation_id', '=', 'designations.id')
            ->where('employees.id', $id)
            ->select('employees.*', 'users.email', 'departments.name as department_name', 'designations.title as designation_title')
            ->firstOrFail();
        $attendance = DB::table('attendance_days')->where('employee_id', $id)->orderByDesc('attendance_date')->limit(10)->get();
        $tasks = DB::table('tasks')->join('projects', 'tasks.project_id', '=', 'projects.id')->where('tasks.assignee_id', $id)->select('tasks.*', 'projects.code as project_code')->get();
        $balances = DB::table('leave_balances')->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')->where('employee_id', $id)->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code')->get();
        return view('employees.show', compact('employee', 'attendance', 'tasks', 'balances'));
    }

    public function destroy(int $id)
    {
        $emp = DB::table('employees')->where('id', $id)->firstOrFail();
        DB::table('users')->where('id', $emp->user_id)->delete();
        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }
}
