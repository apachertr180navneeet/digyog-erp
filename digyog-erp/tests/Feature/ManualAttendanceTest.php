<?php

namespace Tests\Feature;

use App\Models\AttendanceAuditLog;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceDay;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ManualAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private function createTestActorAndEmployee(): array
    {
        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id')
            ?? DB::table('roles')->insertGetId(['name' => 'Admin', 'slug' => 'admin', 'created_at' => now(), 'updated_at' => now()]);
        $empRoleId = DB::table('roles')->where('slug', 'employee')->value('id')
            ?? DB::table('roles')->insertGetId(['name' => 'Employee', 'slug' => 'employee', 'created_at' => now(), 'updated_at' => now()]);

        $admin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Test Admin',
            'email' => 'admin_' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $empUser = User::create([
            'role_id' => $empRoleId,
            'name' => 'Test Employee',
            'email' => 'emp_' . uniqid() . '@test.local',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $employeeId = DB::table('employees')->insertGetId([
            'user_id' => $empUser->id,
            'employee_code' => 'TST-' . rand(100, 999),
            'first_name' => 'Test',
            'last_name' => 'Employee',
            'joining_date' => '2026-01-01',
            'monthly_salary' => 30000,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$admin, $empUser, $employeeId];
    }

    public function test_admin_can_create_manual_attendance_and_prevent_duplicates(): void
    {
        [$admin, , $employeeId] = $this->createTestActorAndEmployee();
        $service = app(AttendanceService::class);
        $date = '2026-11-10';

        $day = $service->createManualAttendance([
            'employee_id' => $employeeId,
            'attendance_date' => $date,
            'check_in_time' => '09:00',
            'check_out_time' => '18:00',
            'break_minutes' => 30,
            'status' => 'Present',
            'reason' => 'Mobile app was not working on arrival',
        ], $admin->id);

        $this->assertEquals('MANUAL ENTRY', $day->entry_type);
        $this->assertEquals(540, $day->gross_minutes);
        $this->assertEquals(30, $day->break_minutes);
        $this->assertEquals(510, $day->net_minutes);

        $this->assertDatabaseHas('attendance_audit_logs', [
            'attendance_day_id' => $day->id,
            'employee_id' => $employeeId,
            'updated_status' => 'Present',
            'action_type' => 'Manual Entry',
        ]);

        // Duplicate for same employee & date must throw ValidationException
        $this->expectException(ValidationException::class);
        $service->createManualAttendance([
            'employee_id' => $employeeId,
            'attendance_date' => $date,
            'check_in_time' => '09:00',
            'check_out_time' => '18:00',
            'break_minutes' => 0,
            'status' => 'Present',
            'reason' => 'Duplicate attempt',
        ], $admin->id);
    }

    public function test_checkout_validation_and_overnight_shift_support(): void
    {
        [$admin, , $employeeId] = $this->createTestActorAndEmployee();
        $service = app(AttendanceService::class);

        try {
            $service->parseAndValidateTimes('2026-11-11', '18:00', '09:00', false);
            $this->fail('Expected ValidationException when check-out is earlier than check-in.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('check_out_time', $e->errors());
        }

        // With overnight shift enabled, 22:00 -> 06:00 next day = 480 minutes
        $day = $service->createManualAttendance([
            'employee_id' => $employeeId,
            'attendance_date' => '2026-11-11',
            'check_in_time' => '22:00',
            'check_out_time' => '06:00',
            'break_minutes' => 0,
            'status' => 'Present',
            'reason' => 'Approved overnight deployment shift',
            'allow_overnight' => true,
        ], $admin->id);

        $this->assertTrue($day->crosses_midnight);
        $this->assertEquals(480, $day->net_minutes);
    }

    public function test_correction_preserves_audit_history_and_request_approval_notifies_employee(): void
    {
        [$admin, $empUser, $employeeId] = $this->createTestActorAndEmployee();
        $service = app(AttendanceService::class);
        $date = '2026-11-12';

        // Employee submits missed attendance request
        $req = $service->submitCorrectionRequest($employeeId, [
            'attendance_date' => $date,
            'issue_type' => 'Forgot Check-In',
            'requested_status' => 'Present',
            'requested_check_in_time' => '09:15',
            'requested_check_out_time' => '18:15',
            'requested_break_minutes' => 30,
            'reason' => 'Forgot to check in due to urgent client call',
        ]);

        $this->assertEquals('Pending', $req->status);

        // Admin approves request -> creates attendance + audit log + notifies employee
        $approved = $service->approveCorrectionRequest($req->id, $admin->id, 'Verified with manager');
        $this->assertEquals('Approved', $approved->status);

        $day = AttendanceDay::where('employee_id', $employeeId)->where('attendance_date', $date)->first();
        $this->assertNotNull($day);
        $this->assertEquals('Approved Request', $day->source);

        // Now admin corrects it -> entry_type becomes CORRECTED & 2 immutable audit logs exist
        $updatedDay = $service->updateAttendance($day->id, [
            'check_in_time' => '09:00',
            'check_out_time' => '18:30',
            'break_minutes' => 30,
            'status' => 'Present',
            'reason' => 'Adjusted to actual arrival time',
        ], $admin->id);

        $this->assertEquals('CORRECTED', $updatedDay->entry_type);
        $this->assertEquals(2, AttendanceAuditLog::where('attendance_day_id', $day->id)->count());

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $empUser->id,
            'category' => 'Attendance',
            'title' => 'Attendance Request Approved',
        ]);
    }

    public function test_locked_payroll_period_blocks_manual_attendance_changes(): void
    {
        [$admin, , $employeeId] = $this->createTestActorAndEmployee();
        $service = app(AttendanceService::class);

        DB::table('payroll_runs')->insert([
            'period_label' => 'October 2026 Test-' . uniqid(),
            'month' => 10,
            'year' => 2026,
            'divisor_days' => 30,
            'status' => 'Locked',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        $service->createManualAttendance([
            'employee_id' => $employeeId,
            'attendance_date' => '2026-10-15',
            'check_in_time' => '09:00',
            'check_out_time' => '18:00',
            'break_minutes' => 0,
            'status' => 'Present',
            'reason' => 'Should be blocked because October 2026 payroll is Locked',
        ], $admin->id);
    }
}
