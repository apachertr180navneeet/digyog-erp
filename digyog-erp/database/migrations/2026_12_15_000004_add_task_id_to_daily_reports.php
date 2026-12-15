<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('daily_reports', 'task_id')) {
            Schema::table('daily_reports', function (Blueprint $table) {
                $table->foreignId('task_id')->nullable()->after('project_id')->constrained('tasks')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('daily_reports', 'task_id')) {
            Schema::table('daily_reports', function (Blueprint $table) {
                $table->dropConstrainedForeignId('task_id');
            });
        }
    }
};
