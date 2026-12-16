<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        $roles = DB::table('roles')
            ->select(
                'roles.*',
                DB::raw('(SELECT COUNT(*) FROM users WHERE users.role_id = roles.id) as users_count'),
                DB::raw('(SELECT COUNT(*) FROM role_permissions WHERE role_permissions.role_id = roles.id) as permissions_count')
            )
            ->orderBy('roles.id')
            ->get();

        $totalPermissions = DB::table('permissions')->count();
        return view('roles.index', compact('roles', 'totalPermissions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:roles,name',
            'description' => 'nullable|string|max:200',
        ]);

        $slug = Str::slug($data['name']);
        if (DB::table('roles')->where('slug', $slug)->exists()) {
            $slug .= '-' . time();
        }

        $roleId = DB::table('roles')->insertGetId([
            'name' => trim($data['name']),
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('roles.permissions', $roleId)->with('success', 'Role created! Now assign permissions.');
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60|unique:roles,name,' . $id,
            'description' => 'nullable|string|max:200',
        ]);

        DB::table('roles')->where('id', $id)->update([
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Role updated successfully!');
    }

    public function destroy(Request $request, int $id)
    {
        $role = DB::table('roles')->where('id', $id)->firstOrFail();
        if ($role->slug === 'admin') {
            $msg = 'The Admin role cannot be deleted.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }
        $usersCount = DB::table('users')->where('role_id', $id)->count();
        if ($usersCount > 0) {
            $msg = "Cannot delete {$role->name} — {$usersCount} user(s) are assigned to this role.";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }
        DB::table('roles')->where('id', $id)->delete();
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Role deleted.']);
        }
        return back()->with('success', 'Role deleted.');
    }

    public function permissions(int $id)
    {
        $role = DB::table('roles')->where('id', $id)->firstOrFail();
        $grouped = DB::table('permissions')->orderBy('module')->orderBy('id')->get()->groupBy('module');
        $assignedIds = DB::table('role_permissions')->where('role_id', $id)->pluck('permission_id')->toArray();

        return view('roles.permissions', compact('role', 'grouped', 'assignedIds'));
    }

    public function savePermissions(Request $request, int $id)
    {
        $role = DB::table('roles')->where('id', $id)->firstOrFail();
        $permIds = array_map('intval', $request->input('permissions', []));

        DB::transaction(function () use ($id, $permIds) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            $now = now();
            foreach (array_unique($permIds) as $pid) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $pid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        return back()->with('success', "Permissions updated for {$role->name} (" . count(array_unique($permIds)) . ' enabled).');
    }
}
