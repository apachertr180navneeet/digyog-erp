<?php

namespace App\Http\Controllers;

use App\Support\CodeGenerator;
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
            ->leftJoin('users as mgr_u', 'employees.manager_user_id', '=', 'mgr_u.id')
            ->leftJoin('employees as mgr', 'employees.manager_id', '=', 'mgr.id')
            ->select(
                'employees.*',
                'users.email',
                'departments.name as department_name',
                'designations.title as designation_title',
                DB::raw("COALESCE(mgr_u.name, CONCAT(mgr.first_name,' ',mgr.last_name)) as manager_name")
            );

        if ($search = trim((string) $request->query('q'))) {
            $q->where(function ($w) use ($search) {
                $w->where('employees.employee_code', 'like', "%$search%")
                  ->orWhere('employees.first_name', 'like', "%$search%")
                  ->orWhere('employees.last_name', 'like', "%$search%")
                  ->orWhere('users.email', 'like', "%$search%")
                  ->orWhere('employees.phone', 'like', "%$search%");
            });
        }
        if ($deptId = $request->query('department_id')) {
            $q->where('employees.department_id', $deptId);
        }
        if ($status = $request->query('status')) {
            $q->where('employees.status', $status);
        }

        $employees = $q->orderByDesc('employees.id')->get();
        $departments = DB::table('departments')->orderBy('name')->get();

        $stats = [
            'total' => DB::table('employees')->count(),
            'active' => DB::table('employees')->where('status', 'Active')->count(),
            'on_leave' => DB::table('employees')->where('status', 'On Leave')->count(),
            'departments' => DB::table('departments')->count(),
        ];

        return view('employees.index', compact('employees', 'departments', 'stats'));
    }

    public function create()
    {
        $departments = DB::table('departments')->where('is_active', true)->orderBy('name')->get();
        $designations = DB::table('designations')->where('is_active', true)->orderBy('title')->get();
        $employmentTypes = DB::table('employment_types')->where('is_active', true)->orderBy('name')->get();
        $roles = DB::table('roles')->orderBy('id')->get();
        $managers = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->where('users.is_active', true)
            ->select('users.id', 'users.name', 'roles.name as role_name')
            ->orderBy('roles.id')
            ->orderBy('users.name')
            ->get();
        $nextCode = CodeGenerator::next('employees', 'employee_code', 'DYG-', 3, 1);
        return view('employees.create', compact('departments', 'designations', 'employmentTypes', 'roles', 'managers', 'nextCode'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_code' => 'required|string|max:20|unique:employees,employee_code',
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|max:20',
            'emergency_contact' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'joining_date' => 'required|date',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'manager_user_id' => 'nullable|exists:users,id',
            'role_id' => 'nullable|exists:roles,id',
            'password' => 'nullable|string|min:6|confirmed',
            'employment_type' => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'monthly_salary' => 'required|numeric|min:0',
            'skills' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $imagePath = $this->uploadImage($request, 'employees');

        DB::transaction(function () use ($data, $imagePath) {
            $uid = DB::table('users')->insertGetId([
                'role_id' => $data['role_id'] ?? DB::table('roles')->where('slug', 'employee')->value('id'),
                'name' => trim($data['first_name'] . ' ' . $data['last_name']),
                'email' => $data['email'],
                'password' => Hash::make(!empty($data['password']) ? $data['password'] : 'password'),
                'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $colors = ['#2563EB', '#4F46E5', '#0891B2', '#16A34A', '#D97706', '#DC2626'];
            $eid = DB::table('employees')->insertGetId([
                'user_id' => $uid,
                'employee_code' => $data['employee_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'emergency_contact' => $data['emergency_contact'] ?? null,
                'address' => $data['address'] ?? null,
                'joining_date' => $data['joining_date'],
                'department_id' => $data['department_id'] ?? null,
                'designation_id' => $data['designation_id'] ?? null,
                'manager_user_id' => $data['manager_user_id'] ?? null,
                'employment_type' => $data['employment_type'] ?? 'Full-Time',
                'status' => $data['status'] ?? 'Active',
                'monthly_salary' => $data['monthly_salary'],
                'skills' => $data['skills'] ?? null,
                'avatar_color' => $colors[array_rand($colors)],
                'image_path' => $imagePath,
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

        $loginMsg = !empty($data['password'])
            ? 'Employee added with custom login password!'
            : 'Employee added! Default login password: password';
        return redirect()->route('employees.index')->with('success', $loginMsg);
    }

    public function show(Request $request, int $id)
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
        $balances = DB::table('leave_balances')->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')->where('employee_id', $id)->where('year', now('Asia/Kolkata')->year)->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code')->get();

        $calMonth = (int) $request->query('month', now('Asia/Kolkata')->month);
        $calYear = (int) $request->query('year', now('Asia/Kolkata')->year);
        $calRecords = app(\App\Services\AttendanceService::class)->getCalendarDataForEmployee($id, $calYear, $calMonth);

        return view('employees.show', compact('employee', 'attendance', 'tasks', 'balances', 'calMonth', 'calYear', 'calRecords'));
    }

    public function edit(int $id)
    {
        $employee = DB::table('employees')
            ->join('users', 'employees.user_id', '=', 'users.id')
            ->where('employees.id', $id)
            ->select('employees.*', 'users.email', 'users.role_id')
            ->firstOrFail();
        $departments = DB::table('departments')->where('is_active', true)->orderBy('name')->get();
        $designations = DB::table('designations')->where('is_active', true)->orderBy('title')->get();
        $employmentTypes = DB::table('employment_types')->where('is_active', true)->orderBy('name')->get();
        $roles = DB::table('roles')->orderBy('id')->get();
        $managers = DB::table('users')
            ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
            ->where('users.is_active', true)
            ->where('users.id', '!=', $employee->user_id)
            ->select('users.id', 'users.name', 'roles.name as role_name')
            ->orderBy('roles.id')
            ->orderBy('users.name')
            ->get();
        return view('employees.edit', compact('employee', 'departments', 'designations', 'employmentTypes', 'roles', 'managers'));
    }

    public function update(Request $request, int $id)
    {
        $employee = DB::table('employees')->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'employee_code' => 'required|string|max:20|unique:employees,employee_code,' . $id,
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $employee->user_id,
            'phone' => 'nullable|string|max:30',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|max:20',
            'emergency_contact' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'joining_date' => 'required|date',
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'manager_user_id' => 'nullable|exists:users,id',
            'role_id' => 'nullable|exists:roles,id',
            'password' => 'nullable|string|min:6|confirmed',
            'employment_type' => 'nullable|string|max:30',
            'monthly_salary' => 'required|numeric|min:0',
            'skills' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $imagePath = $this->uploadImage($request, 'employees', $employee->image_path ?? null);

        DB::transaction(function () use ($data, $employee, $id, $imagePath) {
            $userUpdate = [
                'role_id' => $data['role_id'] ?? null,
                'name' => trim($data['first_name'] . ' ' . $data['last_name']),
                'email' => $data['email'],
                'updated_at' => now(),
            ];
            if (!empty($data['password'])) {
                $userUpdate['password'] = Hash::make($data['password']);
            }
            DB::table('users')->where('id', $employee->user_id)->update($userUpdate);

            DB::table('employees')->where('id', $id)->update([
                'employee_code' => $data['employee_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'emergency_contact' => $data['emergency_contact'] ?? null,
                'address' => $data['address'] ?? null,
                'joining_date' => $data['joining_date'],
                'department_id' => $data['department_id'] ?? null,
                'designation_id' => $data['designation_id'] ?? null,
                'manager_user_id' => $data['manager_user_id'] ?? null,
                'employment_type' => $data['employment_type'] ?? 'Full-Time',
                'monthly_salary' => $data['monthly_salary'],
                'skills' => $data['skills'] ?? null,
                'image_path' => $imagePath,
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('employees.index')->with('success', 'Employee updated successfully!');
    }

    public function toggleStatus(Request $request, int $id)
    {
        $emp = DB::table('employees')->where('id', $id)->firstOrFail();
        $nextStatus = $emp->status === 'Active' ? 'Inactive' : 'Active';
        DB::transaction(function () use ($emp, $id, $nextStatus) {
            DB::table('employees')->where('id', $id)->update([
                'status' => $nextStatus,
                'updated_at' => now(),
            ]);
            DB::table('users')->where('id', $emp->user_id)->update([
                'is_active' => $nextStatus === 'Active',
                'updated_at' => now(),
            ]);
        });
        $msg = "{$emp->first_name} {$emp->last_name} marked as {$nextStatus}.";
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_active' => $nextStatus === 'Active', 'status' => $nextStatus, 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function destroy(Request $request, int $id)
    {
        $emp = DB::table('employees')->where('id', $id)->firstOrFail();
        if (!empty($emp->image_path) && file_exists(public_path($emp->image_path))) {
            @unlink(public_path($emp->image_path));
        }
        DB::table('users')->where('id', $emp->user_id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Employee deleted.']);
        }
        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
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
