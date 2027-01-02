<?php

namespace App\Http\Controllers;

use App\Support\CodeGenerator;
use Carbon\Carbon;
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

        $todayIst = Carbon::today('Asia/Kolkata');
        $todayDate = $todayIst->toDateString();
        $dayStartUtc = $todayIst->copy()->setTimezone('UTC')->toDateTimeString();
        $dayEndUtc = $todayIst->copy()->endOfDay()->setTimezone('UTC')->toDateTimeString();

        $empIds = $employees->pluck('id')->all();
        $todayCompletedMap = collect();
        $todayAssignedMap = collect();
        $todayMinsMap = collect();

        if (!empty($empIds)) {
            $todayCompletedMap = DB::table('tasks')
                ->whereIn('assignee_id', $empIds)
                ->where('status', 'Completed')
                ->whereRaw('COALESCE(completed_at, updated_at) BETWEEN ? AND ?', [$dayStartUtc, $dayEndUtc])
                ->selectRaw('assignee_id, COUNT(*) as cnt')
                ->groupBy('assignee_id')
                ->pluck('cnt', 'assignee_id');

            $todayAssignedMap = DB::table('tasks')
                ->whereIn('assignee_id', $empIds)
                ->where(function ($w) use ($todayDate, $dayStartUtc, $dayEndUtc) {
                    $w->whereDate('start_date', $todayDate)
                      ->orWhere(function ($w2) use ($dayStartUtc, $dayEndUtc) {
                          $w2->whereNull('start_date')
                             ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc]);
                      });
                })
                ->selectRaw('assignee_id, COUNT(*) as cnt')
                ->groupBy('assignee_id')
                ->pluck('cnt', 'assignee_id');

            $todayMinsMap = DB::table('time_entries')
                ->whereIn('employee_id', $empIds)
                ->whereDate('work_date', $todayDate)
                ->selectRaw('employee_id, COALESCE(SUM(duration_minutes), 0) as mins')
                ->groupBy('employee_id')
                ->pluck('mins', 'employee_id');
        }

        $todayWorkByEmp = $employees->mapWithKeys(fn ($e) => [
            $e->id => (object) [
                'completed' => (int) ($todayCompletedMap->get($e->id, 0)),
                'assigned' => (int) ($todayAssignedMap->get($e->id, 0)),
                'minutes' => (int) ($todayMinsMap->get($e->id, 0)),
            ],
        ]);

        $stats = [
            'total' => DB::table('employees')->count(),
            'active' => DB::table('employees')->where('status', 'Active')->count(),
            'on_leave' => DB::table('employees')->where('status', 'On Leave')->count(),
            'departments' => DB::table('departments')->count(),
        ];

        return view('employees.index', compact('employees', 'departments', 'stats', 'todayWorkByEmp', 'todayDate'));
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
            LeaveController::ensureEmployeeBalancesForYear($eid, now('Asia/Kolkata')->year);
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
        \App\Services\TaskDetailService::attachDriveLinks('employee', $tasks);
        $currentYear = now('Asia/Kolkata')->year;
        LeaveController::ensureEmployeeBalancesForYear($id, $currentYear);
        $balances = LeaveController::attachQuotaMetrics(
            DB::table('leave_balances')
                ->join('leave_types', 'leave_balances.leave_type_id', '=', 'leave_types.id')
                ->where('employee_id', $id)
                ->where('year', $currentYear)
                ->select('leave_balances.*', 'leave_types.name as type_name', 'leave_types.code', 'leave_types.carry_forward', 'leave_types.annual_quota')
                ->get(),
            $currentYear
        );

        $calMonth = (int) $request->query('month', now('Asia/Kolkata')->month);
        $calYear = (int) $request->query('year', now('Asia/Kolkata')->year);
        $calRecords = app(\App\Services\AttendanceService::class)->getCalendarDataForEmployee($id, $calYear, $calMonth);

        $todayIst = Carbon::today('Asia/Kolkata');
        $rawWorkDate = (string) $request->query('work_date', $todayIst->toDateString());
        try {
            $workCarbon = Carbon::createFromFormat('Y-m-d', $rawWorkDate, 'Asia/Kolkata')->startOfDay();
        } catch (\Throwable $e) {
            $workCarbon = $todayIst->copy();
        }
        $workDate = $workCarbon->toDateString();
        $dayStartUtc = $workCarbon->copy()->setTimezone('UTC')->toDateTimeString();
        $dayEndUtc = $workCarbon->copy()->endOfDay()->setTimezone('UTC')->toDateTimeString();

        $completedToday = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
            ->where('tasks.assignee_id', $id)
            ->where('tasks.status', 'Completed')
            ->whereRaw('COALESCE(tasks.completed_at, tasks.updated_at) BETWEEN ? AND ?', [$dayStartUtc, $dayEndUtc])
            ->select(
                'tasks.id', 'tasks.code', 'tasks.title', 'tasks.priority',
                'tasks.completed_at', 'tasks.updated_at',
                'projects.name as project_name',
                'task_categories.name as category_name', 'task_categories.color as category_color'
            )
            ->orderByDesc(DB::raw('COALESCE(tasks.completed_at, tasks.updated_at)'))
            ->get();

        $assignedToday = DB::table('tasks')
            ->join('projects', 'tasks.project_id', '=', 'projects.id')
            ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
            ->where('tasks.assignee_id', $id)
            ->where(function ($w) use ($workDate, $dayStartUtc, $dayEndUtc) {
                $w->whereDate('tasks.start_date', $workDate)
                  ->orWhere(function ($w2) use ($dayStartUtc, $dayEndUtc) {
                      $w2->whereNull('tasks.start_date')
                         ->whereBetween('tasks.created_at', [$dayStartUtc, $dayEndUtc]);
                  });
            })
            ->select(
                'tasks.id', 'tasks.code', 'tasks.title', 'tasks.status',
                'projects.name as project_name',
                'task_categories.name as category_name', 'task_categories.color as category_color'
            )
            ->orderByDesc('tasks.id')
            ->get();

        $activeCount = (int) DB::table('tasks')
            ->where('assignee_id', $id)
            ->whereIn('status', ['In Progress', 'In Review', 'Testing'])
            ->count();

        $trackedMinutes = (int) DB::table('time_entries')
            ->where('employee_id', $id)
            ->whereDate('work_date', $workDate)
            ->sum('duration_minutes');

        $assignedCount = $assignedToday->count();
        $completedCount = $completedToday->count();
        $dailyWork = (object) [
            'date' => $workDate,
            'prev_date' => $workCarbon->copy()->subDay()->toDateString(),
            'next_date' => $workCarbon->copy()->addDay()->toDateString(),
            'is_today' => $workDate === $todayIst->toDateString(),
            'assigned_count' => $assignedCount,
            'completed_count' => $completedCount,
            'active_count' => $activeCount,
            'tracked_minutes' => $trackedMinutes,
            'completion_rate' => $assignedCount > 0 ? min(100, (int) round(($completedCount / $assignedCount) * 100)) : ($completedCount > 0 ? 100 : 0),
            'completed_tasks' => $completedToday,
            'assigned_tasks' => $assignedToday,
        ];

        return view('employees.show', compact('employee', 'attendance', 'tasks', 'balances', 'currentYear', 'calMonth', 'calYear', 'calRecords', 'dailyWork'));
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
