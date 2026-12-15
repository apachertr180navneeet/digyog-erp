<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ErpModuleController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Public / Auth
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated ERP Routes
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Employees & Masters
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{id}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{id}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{id}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    Route::get('/departments', [MasterController::class, 'departments'])->name('departments.index');
    Route::post('/departments', [MasterController::class, 'storeDepartment'])->name('departments.store');
    Route::put('/departments/{id}', [MasterController::class, 'updateDepartment'])->name('departments.update');
    Route::post('/departments/{id}/toggle-status', [MasterController::class, 'toggleDepartment'])->name('departments.toggle');
    Route::delete('/departments/{id}', [MasterController::class, 'destroyDepartment'])->name('departments.destroy');

    Route::get('/designations', [MasterController::class, 'designations'])->name('designations.index');
    Route::post('/designations', [MasterController::class, 'storeDesignation'])->name('designations.store');
    Route::put('/designations/{id}', [MasterController::class, 'updateDesignation'])->name('designations.update');
    Route::post('/designations/{id}/toggle-status', [MasterController::class, 'toggleDesignation'])->name('designations.toggle');
    Route::delete('/designations/{id}', [MasterController::class, 'destroyDesignation'])->name('designations.destroy');

    // Attendance (Enforced Server Rules)
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');
    Route::post('/attendance/break-start', [AttendanceController::class, 'startBreak'])->name('attendance.break.start');
    Route::post('/attendance/break-end', [AttendanceController::class, 'endBreak'])->name('attendance.break.end');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    // Teams
    Route::get('/teams', [ErpModuleController::class, 'teams'])->name('teams.index');

    // Tasks & Kanban
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/kanban', [TaskController::class, 'kanban'])->name('tasks.kanban');
    Route::post('/tasks/{id}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::post('/tasks/{id}/carry-forward', [TaskController::class, 'carryForward'])->name('tasks.carry-forward');

    // Time Tracking & Daily Reports
    Route::get('/time-tracking', [ErpModuleController::class, 'timeTracking'])->name('time-tracking.index');
    Route::post('/time-tracking', [ErpModuleController::class, 'storeTimeEntry'])->name('time-tracking.store');
    Route::get('/daily-reports', [ErpModuleController::class, 'dailyReports'])->name('daily-reports.index');
    Route::post('/daily-reports', [ErpModuleController::class, 'storeDailyReport'])->name('daily-reports.store');

    // Leaves (FINAL: Employee -> Manager -> HR -> Final Approval)
    Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [LeaveController::class, 'store'])->name('leaves.store');
    Route::post('/leaves/{id}/manager-approve', [LeaveController::class, 'managerApprove'])->name('leaves.manager-approve');
    Route::post('/leaves/{id}/hr-approve', [LeaveController::class, 'hrFinalApprove'])->name('leaves.hr-approve');
    Route::post('/leaves/{id}/reject', [LeaveController::class, 'reject'])->name('leaves.reject');

    // Payroll (FINAL: Attendance-Based Salary | HR Draft -> Manager -> HR Final -> Locked)
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
    Route::post('/payroll/{id}/manager-approve', [PayrollController::class, 'managerApprove'])->name('payroll.manager-approve');
    Route::post('/payroll/{id}/hr-approve', [PayrollController::class, 'hrApproveAndLock'])->name('payroll.hr-approve');
    Route::post('/payroll/{id}/reject', [PayrollController::class, 'reject'])->name('payroll.reject');
    Route::get('/payroll/payslip/{itemId}', [PayrollController::class, 'payslip'])->name('payroll.payslip');

    // Insights & System
    Route::get('/performance', [ErpModuleController::class, 'performance'])->name('performance.index');
    Route::post('/performance/weights', [ErpModuleController::class, 'updateWeights'])->name('performance.weights');
    Route::get('/calendar', [ErpModuleController::class, 'calendar'])->name('calendar.index');
    Route::get('/reports', [ErpModuleController::class, 'reports'])->name('reports.index');
    Route::get('/notifications', [ErpModuleController::class, 'notifications'])->name('notifications.index');
    // Roles & Permissions (RBAC)
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::put('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/roles/{id}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
    Route::post('/roles/{id}/permissions', [RoleController::class, 'savePermissions'])->name('roles.permissions.save');

    Route::get('/settings', [ErpModuleController::class, 'settings'])->name('settings.index');
    Route::get('/profile', [ErpModuleController::class, 'profile'])->name('profile.index');
    Route::post('/profile', [ErpModuleController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [ErpModuleController::class, 'updatePassword'])->name('profile.password');
});
