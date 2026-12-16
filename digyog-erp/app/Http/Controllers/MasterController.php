<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MasterController extends Controller
{
    /* ======================== DEPARTMENTS ======================== */
    public function departments()
    {
        $departments = DB::table('departments')
            ->leftJoin('users', 'departments.head_user_id', '=', 'users.id')
            ->select(
                'departments.*',
                'users.name as head_name',
                DB::raw('(SELECT COUNT(*) FROM employees WHERE employees.department_id = departments.id) as employee_count'),
                DB::raw('(SELECT COUNT(*) FROM designations WHERE designations.department_id = departments.id) as designation_count')
            )
            ->orderBy('departments.name')
            ->get();

        $users = DB::table('users')->where('is_active', true)->orderBy('name')->get();
        $nextCode = 'DEP-' . str_pad(DB::table('departments')->count() + 1, 2, '0', STR_PAD_LEFT);

        return view('masters.departments', compact('departments', 'users', 'nextCode'));
    }

    public function storeDepartment(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:departments,code',
            'name' => 'required|string|max:120|unique:departments,name',
            'head_user_id' => 'nullable|exists:users,id',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('departments')->insertGetId([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'head_user_id' => $data['head_user_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $id,
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
            ]);
        }

        return back()->with('success', 'Department added successfully!');
    }

    public function updateDepartment(Request $request, int $id)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:departments,code,' . $id,
            'name' => 'required|string|max:120|unique:departments,name,' . $id,
            'head_user_id' => 'nullable|exists:users,id',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('departments')->where('id', $id)->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'head_user_id' => $data['head_user_id'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Department updated successfully!');
    }

    public function toggleDepartment(Request $request, int $id)
    {
        $dept = DB::table('departments')->where('id', $id)->firstOrFail();
        $next = !$dept->is_active;
        DB::table('departments')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);
        $msg = $dept->name . ' marked as ' . ($next ? 'Active' : 'Inactive') . '.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_active' => $next, 'status' => $next ? 'Active' : 'Inactive', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function destroyDepartment(Request $request, int $id)
    {
        DB::table('departments')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Department deleted.']);
        }
        return back()->with('success', 'Department deleted.');
    }

    /* ======================== DESIGNATIONS ======================== */
    public function designations()
    {
        $designations = DB::table('designations')
            ->leftJoin('departments', 'designations.department_id', '=', 'departments.id')
            ->select(
                'designations.*',
                'departments.name as department_name',
                DB::raw('(SELECT COUNT(*) FROM employees WHERE employees.designation_id = designations.id) as employee_count')
            )
            ->orderBy('designations.title')
            ->get();

        $departments = DB::table('departments')->where('is_active', true)->orderBy('name')->get();
        $nextCode = 'DSG-' . str_pad(DB::table('designations')->count() + 1, 2, '0', STR_PAD_LEFT);

        return view('masters.designations', compact('designations', 'departments', 'nextCode'));
    }

    public function storeDesignation(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:designations,code',
            'title' => 'required|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'level' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        $id = DB::table('designations')->insertGetId([
            'code' => strtoupper(trim($data['code'])),
            'title' => trim($data['title']),
            'department_id' => $data['department_id'] ?? null,
            'level' => $data['level'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $id,
                'code' => strtoupper(trim($data['code'])),
                'title' => trim($data['title']),
            ]);
        }

        return back()->with('success', 'Designation added successfully!');
    }

    public function updateDesignation(Request $request, int $id)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:designations,code,' . $id,
            'title' => 'required|string|max:120',
            'department_id' => 'nullable|exists:departments,id',
            'level' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        DB::table('designations')->where('id', $id)->update([
            'code' => strtoupper(trim($data['code'])),
            'title' => trim($data['title']),
            'department_id' => $data['department_id'] ?? null,
            'level' => $data['level'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Designation updated successfully!');
    }

    public function toggleDesignation(Request $request, int $id)
    {
        $desig = DB::table('designations')->where('id', $id)->firstOrFail();
        $next = !$desig->is_active;
        DB::table('designations')->where('id', $id)->update([
            'is_active' => $next,
            'updated_at' => now(),
        ]);
        $msg = $desig->title . ' marked as ' . ($next ? 'Active' : 'Inactive') . '.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_active' => $next, 'status' => $next ? 'Active' : 'Inactive', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function destroyDesignation(Request $request, int $id)
    {
        DB::table('designations')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Designation deleted.']);
        }
        return back()->with('success', 'Designation deleted.');
    }

    /* ======================== EMPLOYMENT TYPES ======================== */
    public function storeEmploymentType(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:employment_types,name',
        ]);
        $name = trim($data['name']);
        $id = DB::table('employment_types')->insertGetId([
            'name' => $name,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $id, 'name' => $name]);
        }
        return back()->with('success', "Employment type '{$name}' added!");
    }

    /* ======================== TASK CATEGORIES ======================== */
    public function taskCategories()
    {
        $categories = DB::table('task_categories')
            ->select(
                'task_categories.*',
                DB::raw('(SELECT COUNT(*) FROM tasks WHERE tasks.category_id = task_categories.id) as tasks_count')
            )
            ->orderBy('task_categories.name')
            ->get();

        $nextCode = 'CAT-' . str_pad(DB::table('task_categories')->count() + 1, 2, '0', STR_PAD_LEFT);
        return view('masters.task-categories', compact('categories', 'nextCode'));
    }

    public function storeTaskCategory(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:task_categories,code',
            'name' => 'required|string|max:80|unique:task_categories,name',
            'color' => 'nullable|string|max:20',
            'duration_hours' => 'nullable|integer|min:0|max:999',
            'duration_mins' => 'nullable|integer|min:0|max:59',
            'delay_hours' => 'nullable|integer|min:0|max:999',
            'delay_mins' => 'nullable|integer|min:0|max:59',
        ]);
        $code = strtoupper(trim($data['code']));
        $name = trim($data['name']);
        $color = $data['color'] ?? '#2563EB';
        $durationMinutes = $this->resolveDurationMinutes($data, 'duration_hours', 'duration_mins');
        $delayMinutes = $this->resolveDurationMinutes($data, 'delay_hours', 'delay_mins');

        $id = DB::table('task_categories')->insertGetId([
            'code' => $code,
            'name' => $name,
            'color' => $color,
            'duration_minutes' => $durationMinutes,
            'delay_minutes' => $delayMinutes,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $id,
                'code' => $code,
                'name' => $name,
                'color' => $color,
                'duration_minutes' => $durationMinutes,
                'delay_minutes' => $delayMinutes,
            ]);
        }
        return back()->with('success', "Task category '{$name}' added!");
    }

    public function updateTaskCategory(Request $request, int $id)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:task_categories,code,' . $id,
            'name' => 'required|string|max:80|unique:task_categories,name,' . $id,
            'color' => 'nullable|string|max:20',
            'duration_hours' => 'nullable|integer|min:0|max:999',
            'duration_mins' => 'nullable|integer|min:0|max:59',
            'delay_hours' => 'nullable|integer|min:0|max:999',
            'delay_mins' => 'nullable|integer|min:0|max:59',
        ]);
        DB::table('task_categories')->where('id', $id)->update([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'color' => $data['color'] ?? '#2563EB',
            'duration_minutes' => $this->resolveDurationMinutes($data, 'duration_hours', 'duration_mins'),
            'delay_minutes' => $this->resolveDurationMinutes($data, 'delay_hours', 'delay_mins'),
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Task category updated!');
    }

    public function toggleTaskCategory(Request $request, int $id)
    {
        $cat = DB::table('task_categories')->where('id', $id)->firstOrFail();
        $next = !$cat->is_active;
        DB::table('task_categories')->where('id', $id)->update(['is_active' => $next, 'updated_at' => now()]);
        $msg = $cat->name . ' marked as ' . ($next ? 'Active' : 'Inactive') . '.';
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_active' => $next, 'status' => $next ? 'Active' : 'Inactive', 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    public function destroyTaskCategory(Request $request, int $id)
    {
        DB::table('task_categories')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Task category deleted.']);
        }
        return back()->with('success', 'Task category deleted.');
    }

    private function resolveDurationMinutes(array $data, string $hoursKey = 'duration_hours', string $minsKey = 'duration_mins'): ?int
    {
        $hasHours = isset($data[$hoursKey]) && $data[$hoursKey] !== '';
        $hasMins = isset($data[$minsKey]) && $data[$minsKey] !== '';
        if (!$hasHours && !$hasMins) {
            return null;
        }
        $total = ((int) ($data[$hoursKey] ?? 0) * 60) + (int) ($data[$minsKey] ?? 0);
        return $total > 0 ? $total : null;
    }
}
