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
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Public / Auth
Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated ERP Routes (RBAC enforced via `permission:` middleware)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile (always accessible to logged-in user)
    Route::get('/profile', [ErpModuleController::class, 'profile'])->name('profile.index');
    Route::post('/profile', [ErpModuleController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [ErpModuleController::class, 'updatePassword'])->name('profile.password');

    // Employees
    Route::get('/employees', [EmployeeController::class, 'index'])->middleware('permission:employees.view')->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->middleware('permission:employees.create')->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->middleware('permission:employees.create')->name('employees.store');
    Route::get('/employees/{id}', [EmployeeController::class, 'show'])->middleware('permission:employees.view')->name('employees.show');
    Route::get('/employees/{id}/edit', [EmployeeController::class, 'edit'])->middleware('permission:employees.edit')->name('employees.edit');
    Route::put('/employees/{id}', [EmployeeController::class, 'update'])->middleware('permission:employees.edit')->name('employees.update');
    Route::post('/employees/{id}/toggle-status', [EmployeeController::class, 'toggleStatus'])->middleware('permission:employees.edit')->name('employees.toggle');
    Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])->middleware('permission:employees.delete')->name('employees.destroy');

    // Departments & Designations Masters
    Route::middleware('permission:departments.manage')->group(function () {
        Route::get('/departments', [MasterController::class, 'departments'])->name('departments.index');
        Route::post('/departments', [MasterController::class, 'storeDepartment'])->name('departments.store');
        Route::put('/departments/{id}', [MasterController::class, 'updateDepartment'])->name('departments.update');
        Route::post('/departments/{id}/toggle-status', [MasterController::class, 'toggleDepartment'])->name('departments.toggle');
        Route::delete('/departments/{id}', [MasterController::class, 'destroyDepartment'])->name('departments.destroy');
    });

    Route::middleware('permission:designations.manage')->group(function () {
        Route::get('/designations', [MasterController::class, 'designations'])->name('designations.index');
        Route::post('/designations', [MasterController::class, 'storeDesignation'])->name('designations.store');
        Route::put('/designations/{id}', [MasterController::class, 'updateDesignation'])->name('designations.update');
        Route::post('/designations/{id}/toggle-status', [MasterController::class, 'toggleDesignation'])->name('designations.toggle');
        Route::delete('/designations/{id}', [MasterController::class, 'destroyDesignation'])->name('designations.destroy');
    });

    Route::post('/employment-types', [MasterController::class, 'storeEmploymentType'])->middleware('permission:employees.create|employees.edit')->name('employment-types.store');

    // Task Categories Master
    Route::middleware('permission:tasks.manage')->group(function () {
        Route::get('/task-categories', [MasterController::class, 'taskCategories'])->name('task-categories.index');
        Route::post('/task-categories', [MasterController::class, 'storeTaskCategory'])->name('task-categories.store');
        Route::put('/task-categories/{id}', [MasterController::class, 'updateTaskCategory'])->name('task-categories.update');
        Route::post('/task-categories/{id}/toggle-status', [MasterController::class, 'toggleTaskCategory'])->name('task-categories.toggle');
        Route::delete('/task-categories/{id}', [MasterController::class, 'destroyTaskCategory'])->name('task-categories.destroy');
    });

    // Attendance (Enforced Server Rules)
    Route::middleware('permission:attendance.view|attendance.mark')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');
        Route::post('/attendance/break-start', [AttendanceController::class, 'startBreak'])->name('attendance.break.start');
        Route::post('/attendance/break-end', [AttendanceController::class, 'endBreak'])->name('attendance.break.end');
    });

    // Attendance Settings (Admin Only)
    Route::get('/attendance/settings', [AttendanceController::class, 'settings'])->middleware('permission:settings.manage')->name('attendance.settings');
    Route::post('/attendance/settings', [AttendanceController::class, 'saveSettings'])->middleware('permission:settings.manage')->name('attendance.settings.save');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->middleware('permission:projects.view')->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->middleware('permission:projects.manage')->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->middleware('permission:projects.manage')->name('projects.store');
    Route::get('/projects/{id}/edit', [ProjectController::class, 'edit'])->middleware('permission:projects.manage')->name('projects.edit');
    Route::put('/projects/{id}', [ProjectController::class, 'update'])->middleware('permission:projects.manage')->name('projects.update');
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy'])->middleware('permission:projects.manage')->name('projects.destroy');

    // Tasks & Kanban
    Route::get('/tasks', [TaskController::class, 'index'])->middleware('permission:tasks.view')->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->middleware('permission:tasks.manage')->name('tasks.store');
    Route::put('/tasks/{id}', [TaskController::class, 'update'])->middleware('permission:tasks.manage')->name('tasks.update');
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->middleware('permission:tasks.manage')->name('tasks.destroy');
    Route::get('/tasks/kanban', [TaskController::class, 'kanban'])->middleware('permission:tasks.kanban')->name('tasks.kanban');
    Route::post('/tasks/{id}/status', [TaskController::class, 'updateStatus'])->middleware('permission:tasks.kanban|tasks.manage|tasks.view')->name('tasks.status');
    Route::post('/tasks/{id}/carry-forward', [TaskController::class, 'carryForward'])->middleware('permission:tasks.manage')->name('tasks.carry-forward');

    // Time Tracking & Daily Reports
    Route::middleware('permission:time_tracking.view')->group(function () {
        Route::get('/time-tracking', [ErpModuleController::class, 'timeTracking'])->name('time-tracking.index');
        Route::post('/time-tracking', [ErpModuleController::class, 'storeTimeEntry'])->name('time-tracking.store');
        Route::post('/time-tracking/start', [ErpModuleController::class, 'startTimer'])->name('time-tracking.start');
        Route::post('/time-tracking/{id}/stop', [ErpModuleController::class, 'stopTimer'])->name('time-tracking.stop');
        Route::delete('/time-tracking/{id}', [ErpModuleController::class, 'destroyTimeEntry'])->name('time-tracking.destroy');
    });
    Route::middleware('permission:daily_reports.view')->group(function () {
        Route::get('/daily-reports', [ErpModuleController::class, 'dailyReports'])->name('daily-reports.index');
        Route::post('/daily-reports', [ErpModuleController::class, 'storeDailyReport'])->name('daily-reports.store');
        Route::post('/daily-reports/auto-generate', [ErpModuleController::class, 'autoGenerateDailyReports'])->name('daily-reports.auto-generate');
        Route::post('/daily-reports/{id}/approve', [ErpModuleController::class, 'approveDailyReport'])->middleware('permission:tasks.manage')->name('daily-reports.approve');
        Route::post('/daily-reports/{id}/reject', [ErpModuleController::class, 'rejectDailyReport'])->middleware('permission:tasks.manage')->name('daily-reports.reject');
        Route::delete('/daily-reports/{id}', [ErpModuleController::class, 'destroyDailyReport'])->name('daily-reports.destroy');
    });

    // Leaves (FINAL: Employee -> Manager -> HR -> Final Approval)
    Route::get('/leaves', [LeaveController::class, 'index'])->middleware('permission:leaves.view|leaves.apply')->name('leaves.index');
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware('permission:leaves.apply')->name('leaves.store');
    Route::post('/leaves/{id}/manager-approve', [LeaveController::class, 'managerApprove'])->middleware('permission:leaves.approve_manager')->name('leaves.manager-approve');
    Route::post('/leaves/{id}/hr-approve', [LeaveController::class, 'hrFinalApprove'])->middleware('permission:leaves.approve_hr')->name('leaves.hr-approve');
    Route::post('/leaves/{id}/reject', [LeaveController::class, 'reject'])->middleware('permission:leaves.approve_manager|leaves.approve_hr')->name('leaves.reject');

    // Payroll (FINAL: Attendance-Based Salary | HR Draft -> Manager -> HR Final -> Locked)
    Route::get('/payroll', [PayrollController::class, 'index'])->middleware('permission:payroll.view')->name('payroll.index');
    Route::post('/payroll/{id}/manager-approve', [PayrollController::class, 'managerApprove'])->middleware('permission:payroll.approve_manager')->name('payroll.manager-approve');
    Route::post('/payroll/{id}/hr-approve', [PayrollController::class, 'hrApproveAndLock'])->middleware('permission:payroll.approve_hr')->name('payroll.hr-approve');
    Route::post('/payroll/{id}/reject', [PayrollController::class, 'reject'])->middleware('permission:payroll.approve_manager|payroll.approve_hr')->name('payroll.reject');
    Route::get('/payroll/payslip/{itemId}', [PayrollController::class, 'payslip'])->middleware('permission:payroll.view')->name('payroll.payslip');

    // Insights & System
    Route::get('/performance', [ErpModuleController::class, 'performance'])->middleware('permission:performance.view')->name('performance.index');
    Route::post('/performance/weights', [ErpModuleController::class, 'updateWeights'])->middleware('permission:settings.manage')->name('performance.weights');
    Route::get('/calendar', [ErpModuleController::class, 'calendar'])->middleware('permission:calendar.view')->name('calendar.index');
    Route::get('/reports', [ErpModuleController::class, 'reports'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/notifications', [ErpModuleController::class, 'notifications'])->middleware('permission:notifications.view')->name('notifications.index');

    // Roles & Permissions (RBAC)
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::get('/roles/{id}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
        Route::post('/roles/{id}/permissions', [RoleController::class, 'savePermissions'])->name('roles.permissions.save');
    });

    Route::get('/settings', [ErpModuleController::class, 'settings'])->middleware('permission:settings.manage')->name('settings.index');

    // Run pending database migrations (Admin only)
    Route::get('/run-migrations', function () {
        Artisan::call('migrate', ['--force' => true]);
        return response('<pre>' . e(Artisan::output()) . '</pre>', 200)
            ->header('Content-Type', 'text/html');
    })->middleware('permission:settings.manage')->name('system.migrate');
});
