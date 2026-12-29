<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('tasks') && !Schema::hasColumn('tasks', 'completed_at')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->timestamp('completed_at')->nullable()->after('due_date');
            });

            DB::table('tasks')
                ->where('status', 'Completed')
                ->whereNull('completed_at')
                ->update(['completed_at' => DB::raw('updated_at')]);
        }

        if (Schema::hasTable('freelancer_tasks') && !Schema::hasColumn('freelancer_tasks', 'completed_at')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->timestamp('completed_at')->nullable()->after('due_date');
            });

            DB::table('freelancer_tasks')
                ->where('work_status', 'Completed')
                ->whereNull('completed_at')
                ->update(['completed_at' => DB::raw('updated_at')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tasks') && Schema::hasColumn('tasks', 'completed_at')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropColumn('completed_at');
            });
        }

        if (Schema::hasTable('freelancer_tasks') && Schema::hasColumn('freelancer_tasks', 'completed_at')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->dropColumn('completed_at');
            });
        }
    }
};
