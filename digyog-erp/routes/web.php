<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ErpModuleController;
use App\Http\Controllers\FreelancerController;
use App\Http\Controllers\GeoLocationController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskDetailController;
use App\Http\Controllers\TodoController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Public / Auth
Route::get('/', fn () => redirect()->route(auth()->check() ? (auth()->user()->hasRole('freelancer') ? 'freelancer.portal' : 'dashboard') : 'login'));
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/freelancer/login', [AuthController::class, 'showFreelancerLogin'])->name('freelancer.login');
Route::post('/freelancer/login', [AuthController::class, 'freelancerLogin'])->name('freelancer.login.post');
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

    // Attendance (Enforced Server Rules + Manual Management)
    Route::middleware('permission:attendance.view|attendance.mark')->group(function () {
        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn'])->name('attendance.checkin');
        Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut'])->name('attendance.checkout');
        Route::post('/attendance/break-start', [AttendanceController::class, 'startBreak'])->name('attendance.break.start');
        Route::post('/attendance/break-end', [AttendanceController::class, 'endBreak'])->name('attendance.break.end');
        Route::get('/attendance/calendar', [AttendanceManagementController::class, 'calendar'])->name('attendance.calendar');
        Route::get('/attendance/monthly-report', [AttendanceManagementController::class, 'monthlyReport'])->name('attendance.monthly-report');
        Route::get('/attendance/requests', [AttendanceManagementController::class, 'requestsIndex'])->name('attendance.requests.index');
        Route::post('/attendance/requests', [AttendanceManagementController::class, 'storeRequest'])->name('attendance.requests.store');
        Route::get('/attendance/requests/{id}', [AttendanceManagementController::class, 'showRequest'])->name('attendance.requests.show');
    });

    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/attendance/manual/create', [AttendanceManagementController::class, 'createManual'])->name('attendance.manual.create');
        Route::post('/attendance/manual', [AttendanceManagementController::class, 'storeManual'])->name('attendance.manual.store');
        Route::get('/attendance/{id}/edit', [AttendanceManagementController::class, 'edit'])->name('attendance.edit');
        Route::put('/attendance/{id}', [AttendanceManagementController::class, 'update'])->name('attendance.update');
    });

    Route::middleware('permission:attendance.approve')->group(function () {
        Route::post('/attendance/requests/{id}/approve', [AttendanceManagementController::class, 'approveRequest'])->name('attendance.requests.approve');
        Route::post('/attendance/requests/{id}/reject', [AttendanceManagementController::class, 'rejectRequest'])->name('attendance.requests.reject');
    });

    Route::get('/attendance/history', [AttendanceManagementController::class, 'history'])
        ->middleware('permission:attendance.audit|attendance.manage')
        ->name('attendance.history');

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

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index'])->middleware('permission:tasks.view')->name('tasks.index');
    Route::get('/tasks/daily', [TaskController::class, 'dailyReport'])->middleware('permission:tasks.view')->name('tasks.daily');
    Route::get('/tasks/{id}', [TaskDetailController::class, 'showEmployeeTask'])->whereNumber('id')->middleware('permission:tasks.view')->name('tasks.show');
    Route::post('/tasks', [TaskController::class, 'store'])->middleware('permission:tasks.manage|tasks.view')->name('tasks.store');
    Route::put('/tasks/{id}', [TaskController::class, 'update'])->middleware('permission:tasks.manage')->name('tasks.update');
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->middleware('permission:tasks.manage')->name('tasks.destroy');
    Route::post('/tasks/{id}/status', [TaskController::class, 'updateStatus'])->middleware('permission:tasks.manage|tasks.view')->name('tasks.status');
    Route::post('/tasks/{id}/carry-forward', [TaskController::class, 'carryForward'])->middleware('permission:tasks.manage')->name('tasks.carry-forward');

    // Unified Task Details: Resource Links, Attachments, Subtasks, Comments & Reports (Auth enforced inside controller)
    Route::post('/task-resources/{scope}/{id}/links', [TaskDetailController::class, 'storeLink'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.links.store');
    Route::put('/task-resources/links/{linkId}', [TaskDetailController::class, 'updateLink'])->whereNumber('linkId')->name('task-details.links.update');
    Route::delete('/task-resources/links/{linkId}', [TaskDetailController::class, 'destroyLink'])->whereNumber('linkId')->name('task-details.links.destroy');
    Route::post('/task-resources/{scope}/{id}/attachments', [TaskDetailController::class, 'storeAttachment'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.attachments.store');
    Route::get('/task-resources/attachments/{attachmentId}/download', [TaskDetailController::class, 'downloadAttachment'])->whereNumber('attachmentId')->name('task-details.attachments.download');
    Route::delete('/task-resources/attachments/{attachmentId}', [TaskDetailController::class, 'destroyAttachment'])->whereNumber('attachmentId')->name('task-details.attachments.destroy');
    Route::post('/task-resources/{scope}/{id}/subtasks', [TaskDetailController::class, 'storeSubtask'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.subtasks.store');
    Route::post('/task-resources/subtasks/{subtaskId}/toggle', [TaskDetailController::class, 'toggleSubtask'])->whereNumber('subtaskId')->name('task-details.subtasks.toggle');
    Route::delete('/task-resources/subtasks/{subtaskId}', [TaskDetailController::class, 'destroySubtask'])->whereNumber('subtaskId')->name('task-details.subtasks.destroy');
    Route::post('/task-resources/{scope}/{id}/comments', [TaskDetailController::class, 'storeComment'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.comments.store');
    Route::post('/task-resources/{scope}/{id}/completion-report', [TaskDetailController::class, 'submitCompletionReport'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.completion-report');
    Route::put('/task-resources/{scope}/{id}/notes', [TaskDetailController::class, 'updateNotes'])->whereIn('scope', ['employee', 'freelancer'])->whereNumber('id')->name('task-details.notes.update');

    // Time Tracking
    Route::middleware('permission:time_tracking.view')->group(function () {
        Route::get('/time-tracking', [ErpModuleController::class, 'timeTracking'])->name('time-tracking.index');
        Route::post('/time-tracking', [ErpModuleController::class, 'storeTimeEntry'])->name('time-tracking.store');
        Route::post('/time-tracking/start', [ErpModuleController::class, 'startTimer'])->name('time-tracking.start');
        Route::post('/time-tracking/{id}/stop', [ErpModuleController::class, 'stopTimer'])->name('time-tracking.stop');
        Route::delete('/time-tracking/{id}', [ErpModuleController::class, 'destroyTimeEntry'])->name('time-tracking.destroy');
    });

    // Leaves (FINAL: Employee -> Manager -> HR -> Final Approval)
    Route::get('/leaves', [LeaveController::class, 'index'])->middleware('permission:leaves.view|leaves.apply')->name('leaves.index');
    Route::post('/leaves', [LeaveController::class, 'store'])->middleware('permission:leaves.apply')->name('leaves.store');
    Route::post('/leaves/{id}/manager-approve', [LeaveController::class, 'managerApprove'])->middleware('permission:leaves.approve_manager')->name('leaves.manager-approve');
    Route::post('/leaves/{id}/hr-approve', [LeaveController::class, 'hrFinalApprove'])->middleware('permission:leaves.approve_hr')->name('leaves.hr-approve');
    Route::post('/leaves/{id}/reject', [LeaveController::class, 'reject'])->middleware('permission:leaves.approve_manager|leaves.approve_hr')->name('leaves.reject');
    Route::post('/leaves/carry-forward', [LeaveController::class, 'carryForwardNextYear'])->middleware('permission:leaves.approve_hr')->name('leaves.carry-forward');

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
    Route::get('/notifications', [ErpModuleController::class, 'notifications'])->name('notifications.index');
    Route::get('/notifications/poll', [ErpModuleController::class, 'pollNotifications'])->name('notifications.poll');
    Route::post('/notifications/mark-read', [ErpModuleController::class, 'markNotificationsRead'])->name('notifications.mark-read');
    Route::post('/push/subscribe', [ErpModuleController::class, 'savePushSubscription'])->name('push.subscribe');

    // Internal Chat (Admin, Employees & Freelancers)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/monitor', [ChatController::class, 'adminMonitor'])->middleware('permission:settings.manage')->name('chat.monitor');
    Route::get('/chat/unread-summary', [ChatController::class, 'unreadSummary'])->name('chat.unread');
    Route::get('/chat/widget-data', [ChatController::class, 'widgetData'])->name('chat.widget');
    Route::post('/chat/groups', [ChatController::class, 'createGroup'])->name('chat.groups.store');
    Route::get('/chat/groups/{groupId}/details', [ChatController::class, 'groupDetails'])->name('chat.groups.details');
    Route::put('/chat/groups/{groupId}', [ChatController::class, 'updateGroup'])->name('chat.groups.update');
    Route::delete('/chat/groups/{groupId}', [ChatController::class, 'deleteGroup'])->name('chat.groups.destroy');
    Route::get('/chat/groups/{groupId}/messages', [ChatController::class, 'groupMessages'])->name('chat.groups.messages');
    Route::post('/chat/groups/{groupId}/send', [ChatController::class, 'sendGroupMessage'])->name('chat.groups.send');
    Route::get('/chat/{peerId}/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{peerId}/send', [ChatController::class, 'send'])->name('chat.send');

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

    // Admin My To-Do List
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/todos', [TodoController::class, 'index'])->name('todos.index');
        Route::post('/todos', [TodoController::class, 'store'])->name('todos.store');
        Route::put('/todos/{id}', [TodoController::class, 'update'])->name('todos.update');
        Route::post('/todos/{id}/toggle', [TodoController::class, 'toggle'])->name('todos.toggle');
        Route::delete('/todos/{id}', [TodoController::class, 'destroy'])->name('todos.destroy');
    });

    // Freelancer Management (Admin Only)
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/freelancers', [FreelancerController::class, 'index'])->name('freelancers.index');
        Route::get('/freelance-projects', [FreelancerController::class, 'projectsPage'])->name('freelancers.projects');
        Route::get('/freelance-tasks', [FreelancerController::class, 'tasksPage'])->name('freelancers.tasks');
        Route::get('/freelance-categories', [FreelancerController::class, 'categoriesPage'])->name('freelancers.categories');
        Route::get('/freelancers/{id}', [FreelancerController::class, 'show'])->name('freelancers.show');
        Route::post('/freelancers', [FreelancerController::class, 'store'])->name('freelancers.store');
        Route::put('/freelancers/{id}', [FreelancerController::class, 'update'])->name('freelancers.update');
        Route::post('/freelancers/{id}/toggle-status', [FreelancerController::class, 'toggleStatus'])->name('freelancers.toggle');
        Route::delete('/freelancers/{id}', [FreelancerController::class, 'destroy'])->name('freelancers.destroy');
        Route::post('/freelancers/assign-project', [FreelancerController::class, 'assignProject'])->name('freelancers.assign');
        Route::put('/freelancer-assignments/{id}', [FreelancerController::class, 'updateAssignment'])->name('freelancers.assignments.update');
        Route::delete('/freelancer-assignments/{id}', [FreelancerController::class, 'destroyAssignment'])->name('freelancers.assignments.destroy');
        Route::post('/freelancer-assignments/{id}/payments', [FreelancerController::class, 'recordPayment'])->name('freelancers.payments.store');
        Route::post('/freelancers/assign-task', [FreelancerController::class, 'assignTask'])->name('freelancers.tasks.store');
        Route::get('/freelancer-tasks/{id}', [TaskDetailController::class, 'showFreelancerTask'])->whereNumber('id')->name('freelancers.tasks.show');
        Route::put('/freelancer-tasks/{id}', [FreelancerController::class, 'updateTask'])->name('freelancers.tasks.update');
        Route::delete('/freelancer-tasks/{id}', [FreelancerController::class, 'destroyTask'])->name('freelancers.tasks.destroy');
        Route::post('/freelancer-tasks/{id}/payments', [FreelancerController::class, 'recordTaskPayment'])->name('freelancers.tasks.payments.store');
        Route::post('/freelancer-categories', [FreelancerController::class, 'storeCategory'])->name('freelancers.categories.store');
        Route::put('/freelancer-categories/{id}', [FreelancerController::class, 'updateCategory'])->name('freelancers.categories.update');
        Route::delete('/freelancer-categories/{id}', [FreelancerController::class, 'destroyCategory'])->name('freelancers.categories.destroy');
    });

    // Freelancer Login Portal
    Route::middleware('permission:freelancer.portal')->group(function () {
        Route::get('/freelancer-portal', [FreelancerController::class, 'portal'])->name('freelancer.portal');
        Route::post('/freelancer-portal/tasks', [FreelancerController::class, 'storePortalTask'])->name('freelancer.portal.tasks.store');
        Route::get('/freelancer-portal/tasks/{id}', [TaskDetailController::class, 'showFreelancerTask'])->whereNumber('id')->name('freelancer.portal.tasks.show');
        Route::post('/freelancer-portal/assignments/{id}/status', [FreelancerController::class, 'updatePortalWorkStatus'])->name('freelancer.portal.status');
        Route::post('/freelancer-portal/tasks/{id}/status', [FreelancerController::class, 'updatePortalTaskStatus'])->name('freelancer.portal.task-status');
    });

    // Geo-Location Login Management (Admin Only)
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/geo-locations', [GeoLocationController::class, 'index'])->name('geo-locations.index');
        Route::put('/geo-locations/{id}', [GeoLocationController::class, 'update'])->name('geo-locations.update');
        Route::post('/geo-locations/bulk', [GeoLocationController::class, 'bulkAssign'])->name('geo-locations.bulk');
    });

    // Geo-Location Login Management (Admin Only)
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/geo-locations', [GeoLocationController::class, 'index'])->name('geo-locations.index');
        Route::put('/geo-locations/{id}', [GeoLocationController::class, 'update'])->name('geo-locations.update');
        Route::post('/geo-locations/bulk', [GeoLocationController::class, 'bulkAssign'])->name('geo-locations.bulk');
    });

});

// Run pending database migrations & clear cache on server
$runMigrationHandler = function () {
    Artisan::call('migrate', ['--force' => true]);
    $migrateOut = Artisan::output();
    Artisan::call('migrate:status');
    $statusOut = Artisan::output();
    Artisan::call('optimize:clear');
    $cacheOut = Artisan::output();

    return response(
        '<pre style="font-family:monospace;padding:16px;background:#0f172a;color:#e2e8f0;border-radius:8px;">'
        . "=== MIGRATE ===\n" . e($migrateOut)
        . "\n=== MIGRATION STATUS ===\n" . e($statusOut)
        . "\n=== CACHE CLEARED ===\n" . e($cacheOut)
        . '</pre>',
        200
    )->header('Content-Type', 'text/html');
};
Route::get('/run-migrations', $runMigrationHandler)->name('system.migrate');
Route::get('/update-tables', $runMigrationHandler)->name('system.update-tables');
