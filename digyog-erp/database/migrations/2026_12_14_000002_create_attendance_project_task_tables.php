<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Attendance Module (Server UTC timestamps, IST display, multi-session & breaks, midnight-crossing)
        Schema::create('attendance_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 30)->default('Present'); // Present, Late, Half Day, Absent, On Leave, Holiday, Weekly Off
            $table->unsignedInteger('gross_minutes')->default(0);
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('net_minutes')->default(0); // Always gross - break
            $table->boolean('is_late')->default(false);
            $table->boolean('is_early_departure')->default(false);
            $table->boolean('missing_checkout')->default(false);
            $table->boolean('crosses_midnight')->default(false);
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date']);
        });

        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_day_id')->constrained('attendance_days')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->timestamp('checked_in_at');
            $table->timestamp('checked_out_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->string('source', 30)->default('Web'); // Web, Biometric, Correction
            $table->timestamps();
        });

        Schema::create('attendance_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('break_type', 30)->default('Lunch'); // Lunch, Tea, Personal
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->timestamps();
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('issue_type', 60);
            $table->timestamp('requested_check_in')->nullable();
            $table->timestamp('requested_check_out')->nullable();
            $table->text('reason');
            $table->string('status', 30)->default('Pending'); // Pending, Approved, Rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_comment')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        // Teams (Employees can belong to multiple teams)
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // TM-01
            $table->string('name');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('leader_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('role_in_team', 50)->default('Member');
            $table->timestamps();
            $table->unique(['team_id', 'employee_id']);
        });

        // Projects
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // PRJ-101
            $table->string('name');
            $table->string('client_name')->default('Internal (Digyog)');
            $table->text('description')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('priority', 20)->default('Medium'); // Low, Medium, High, Critical
            $table->string('status', 30)->default('Planning'); // Planning, Not Started, In Progress, On Hold, Completed, Cancelled
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->decimal('estimated_hours', 10, 2)->default(0);
            $table->decimal('actual_hours', 10, 2)->default(0);
            $table->decimal('budget', 14, 2)->default(0);
            $table->string('tech_stack')->nullable();
            $table->timestamps();
        });

        Schema::create('project_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'team_id']);
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('role_on_project', 60)->default('Contributor');
            $table->unsignedTinyInteger('allocation_percent')->default(100);
            $table->timestamps();
            $table->unique(['project_id', 'employee_id']);
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->date('target_date');
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status', 30)->default('Planning');
            $table->foreignId('owner_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
        });

        // Tasks & Subtasks (Original Task ID preserved on Carry-Forward!)
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique(); // TSK-201
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('parent_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('task_type', 30)->default('Feature');
            $table->string('priority', 20)->default('Medium');
            $table->string('status', 30)->default('To Do'); // Backlog, To Do, In Progress, In Review, Testing, Completed, On Hold
            $table->date('start_date')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('estimated_hours', 8, 2)->default(0);
            $table->decimal('actual_hours', 8, 2)->default(0);
            $table->unsignedInteger('carry_forward_count')->default(0);
            $table->string('review_status', 30)->nullable(); // Pending, Approved, Rejected
            $table->text('manager_feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('task_carry_forwards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete(); // NEVER duplicates task
            $table->date('previous_due_date')->nullable();
            $table->date('revised_due_date');
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        // Time Tracking (single active timer per employee enforced in controller/service)
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('work_date');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->string('source', 20)->default('Timer'); // Timer, Manual
            $table->boolean('is_running')->default(false);
            $table->boolean('is_billable')->default(true);
            $table->text('notes')->nullable();
            $table->string('approval_status', 20)->default('Pending'); // Pending, Approved, Rejected
            $table->timestamps();
        });

        // Daily Work Reports
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->date('report_date');
            $table->text('work_completed');
            $table->text('pending_work')->nullable();
            $table->text('blockers')->nullable();
            $table->text('next_day_plan')->nullable();
            $table->decimal('hours_spent', 5, 2)->default(0);
            $table->string('status', 30)->default('Submitted'); // Submitted, Approved, Rejected
            $table->text('manager_comment')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
        Schema::dropIfExists('time_entries');
        Schema::dropIfExists('task_comments');
        Schema::dropIfExists('task_carry_forwards');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('project_members');
        Schema::dropIfExists('project_teams');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_breaks');
        Schema::dropIfExists('attendance_sessions');
        Schema::dropIfExists('attendance_days');
    }
};
