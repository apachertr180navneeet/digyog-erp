<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('freelancer_tasks')) {
            Schema::create('freelancer_tasks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('freelancer_id')->constrained('freelancers')->cascadeOnDelete();
                $table->foreignId('freelancer_project_id')->nullable()->constrained('freelancer_projects')->nullOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('task_code', 30)->unique();
                $table->string('task_title', 200);
                $table->string('priority', 20)->default('Medium');
                $table->decimal('agreed_amount', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('Pending');
                $table->string('work_status', 30)->default('Assigned');
                $table->date('assigned_date')->nullable();
                $table->date('due_date')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('freelancer_payments') && !Schema::hasColumn('freelancer_payments', 'freelancer_task_id')) {
            Schema::table('freelancer_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('freelancer_project_id')->nullable()->change();
                $table->foreignId('freelancer_task_id')->nullable()->after('freelancer_project_id')->constrained('freelancer_tasks')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('freelancer_payments') && Schema::hasColumn('freelancer_payments', 'freelancer_task_id')) {
            Schema::table('freelancer_payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('freelancer_task_id');
            });
        }
        Schema::dropIfExists('freelancer_tasks');
    }
};
