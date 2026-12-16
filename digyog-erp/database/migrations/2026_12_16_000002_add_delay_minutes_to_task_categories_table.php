<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('task_categories') && !Schema::hasColumn('task_categories', 'delay_minutes')) {
            Schema::table('task_categories', function (Blueprint $table) {
                $table->unsignedInteger('delay_minutes')->nullable()->after('duration_minutes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('task_categories') && Schema::hasColumn('task_categories', 'delay_minutes')) {
            Schema::table('task_categories', function (Blueprint $table) {
                $table->dropColumn('delay_minutes');
            });
        }
    }
};
