<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $perms = [
            // Dashboard
            ['Dashboard', 'View Dashboard', 'dashboard.view'],
            // Employees & Masters
            ['Employees', 'View Employees', 'employees.view'],
            ['Employees', 'Create Employee', 'employees.create'],
            ['Employees', 'Edit Employee', 'employees.edit'],
            ['Employees', 'Delete Employee', 'employees.delete'],
            ['Masters', 'Manage Departments', 'departments.manage'],
            ['Masters', 'Manage Designations', 'designations.manage'],
            // Attendance
            ['Attendance', 'View Attendance', 'attendance.view'],
            ['Attendance', 'Mark Own Attendance', 'attendance.mark'],
            // Delivery
            ['Projects', 'View Projects', 'projects.view'],
            ['Projects', 'Manage Projects', 'projects.manage'],
            ['Teams', 'View Teams', 'teams.view'],
            ['Tasks', 'View Tasks', 'tasks.view'],
            ['Tasks', 'Manage Tasks', 'tasks.manage'],
            ['Tasks', 'Access Kanban Board', 'tasks.kanban'],
            ['Time Tracking', 'Access Time Tracking', 'time_tracking.view'],
            ['Daily Reports', 'Access Daily Reports', 'daily_reports.view'],
            // Leaves
            ['Leaves', 'View Leaves', 'leaves.view'],
            ['Leaves', 'Apply Leave', 'leaves.apply'],
            ['Leaves', 'Manager Leave Approval', 'leaves.approve_manager'],
            ['Leaves', 'HR Final Leave Approval', 'leaves.approve_hr'],
            // Payroll
            ['Payroll', 'View Payroll', 'payroll.view'],
            ['Payroll', 'Manager Payroll Approval', 'payroll.approve_manager'],
            ['Payroll', 'HR Final Payroll Lock', 'payroll.approve_hr'],
            // Insights & System
            ['Performance', 'View Performance', 'performance.view'],
            ['Calendar', 'View Calendar', 'calendar.view'],
            ['Reports', 'View Reports', 'reports.view'],
            ['Notifications', 'View Notifications', 'notifications.view'],
            ['System', 'Manage Settings', 'settings.manage'],
            ['System', 'Manage Roles & Permissions', 'roles.manage'],
        ];

        $slugToId = [];
        foreach ($perms as [$module, $name, $slug]) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $slug],
                ['module' => $module, 'name' => $name, 'updated_at' => $now, 'created_at' => $now]
            );
            $slugToId[$slug] = DB::table('permissions')->where('slug', $slug)->value('id');
        }

        $roleMap = [
            'admin' => array_keys($slugToId),
            'hr' => [
                'dashboard.view','employees.view','employees.create','employees.edit','employees.delete',
                'departments.manage','designations.manage','attendance.view','attendance.mark',
                'leaves.view','leaves.apply','leaves.approve_hr','payroll.view','payroll.approve_hr',
                'calendar.view','reports.view','notifications.view',
            ],
            'manager' => [
                'dashboard.view','employees.view','attendance.view','attendance.mark',
                'projects.view','projects.manage','teams.view','tasks.view','tasks.manage','tasks.kanban',
                'time_tracking.view','daily_reports.view','leaves.view','leaves.apply','leaves.approve_manager',
                'payroll.view','payroll.approve_manager','performance.view','calendar.view','reports.view','notifications.view',
            ],
            'team-leader' => [
                'dashboard.view','attendance.view','attendance.mark','projects.view','teams.view',
                'tasks.view','tasks.manage','tasks.kanban','time_tracking.view','daily_reports.view',
                'leaves.view','leaves.apply','leaves.approve_manager','calendar.view','notifications.view',
            ],
            'employee' => [
                'dashboard.view','attendance.mark','projects.view','tasks.view','tasks.kanban',
                'time_tracking.view','daily_reports.view','leaves.view','leaves.apply',
                'calendar.view','notifications.view',
            ],
        ];

        foreach ($roleMap as $roleSlug => $slugs) {
            $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
            if (!$roleId) continue;
            foreach ($slugs as $slug) {
                DB::table('role_permissions')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $slugToId[$slug]],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }
}
