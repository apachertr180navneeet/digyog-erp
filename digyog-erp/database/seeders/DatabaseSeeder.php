<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');

        // Seed only core roles
        $adminRoleId = DB::table('roles')->insertGetId([
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Full organization ERP access',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            ['HR', 'hr', 'Employees, Attendance, Leaves final approval & Payroll'],
            ['Project Manager', 'manager', 'Projects, Tasks, Carry-forward, Stage 2 approvals'],
            ['Team Leader', 'team-leader', 'Squad tasks, reviews & daily reports'],
            ['Employee', 'employee', 'Self-service attendance, tasks, leaves & payslips'],
        ] as [$name, $slug, $desc]) {
            DB::table('roles')->insert([
                'name' => $name,
                'slug' => $slug,
                'description' => $desc,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Seed only the primary Admin user — all other ERP tables remain blank
        DB::table('users')->insert([
            'role_id' => $adminRoleId,
            'name' => 'Admin',
            'email' => 'admin@digyog.in',
            'password' => Hash::make('password'),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
