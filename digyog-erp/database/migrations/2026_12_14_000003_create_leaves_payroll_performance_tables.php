<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Leave Management (FINAL WORKFLOW: Employee -> Manager -> HR -> Final Approval)
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // CL, SL, PL, UL, CO
            $table->string('name');
            $table->decimal('annual_quota', 5, 1)->default(0);
            $table->boolean('is_paid')->default(true);
            $table->boolean('carry_forward')->default(false);
            $table->timestamps();
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('allocated', 5, 1)->default(0);
            $table->decimal('used', 5, 1)->default(0);
            $table->decimal('available', 5, 1)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 20)->unique(); // LV-401
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('day_part', 20)->default('Full Day'); // Full Day, First Half, Second Half
            $table->decimal('total_days', 4, 1);
            $table->text('reason');
            $table->string('stage', 40)->default('Manager Pending'); // Manager Pending, HR Pending, Final Approved, Rejected, Cancelled
            $table->foreignId('manager_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('manager_comment')->nullable();
            $table->timestamp('manager_reviewed_at')->nullable();
            $table->foreignId('hr_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('hr_comment')->nullable();
            $table->timestamp('hr_reviewed_at')->nullable();
            $table->boolean('balance_deducted')->default(false); // ONLY true after HR Final Approval!
            $table->timestamps();
        });

        // Attendance-Based Payroll (FINAL WORKFLOW: HR Draft -> Manager -> HR Final -> Locked -> Payslips)
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('type', 20); // Earning, Deduction
            $table->string('calc_note')->nullable();
            $table->boolean('is_statutory')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('period_label', 40)->unique(); // December 2026
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('divisor_days')->default(30);
            $table->string('status', 40)->default('Draft'); // Draft, Manager Review, HR Final Pending, Locked, Rejected
            $table->decimal('total_gross', 14, 2)->default(0);
            $table->decimal('total_deductions', 14, 2)->default(0);
            $table->decimal('total_net', 14, 2)->default(0);
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('manager_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_approved_at')->nullable();
            $table->foreignId('hr_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('hr_approved_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('monthly_salary', 12, 2);
            $table->unsignedTinyInteger('divisor_days');
            $table->decimal('per_day_salary', 12, 2);
            $table->decimal('payable_days', 5, 2);
            $table->decimal('gross_payable', 12, 2);
            $table->decimal('additional_earnings', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });

        // Efficiency Weights (Total = 100%) & Calendar Events
        Schema::create('efficiency_weights', function (Blueprint $table) {
            $table->id();
            $table->string('metric_key', 50)->unique();
            $table->string('metric_label');
            $table->unsignedTinyInteger('weight_percent');
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40)->default('Meeting');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->time('start_time')->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('efficiency_weights');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
