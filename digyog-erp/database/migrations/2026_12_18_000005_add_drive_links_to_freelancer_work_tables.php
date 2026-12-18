<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('freelancer_projects') && !Schema::hasColumn('freelancer_projects', 'drive_links')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->json('drive_links')->nullable()->after('drive_link');
            });
        }

        if (Schema::hasTable('freelancer_tasks') && !Schema::hasColumn('freelancer_tasks', 'drive_links')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->json('drive_links')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('freelancer_projects') && Schema::hasColumn('freelancer_projects', 'drive_links')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->dropColumn('drive_links');
            });
        }

        if (Schema::hasTable('freelancer_tasks') && Schema::hasColumn('freelancer_tasks', 'drive_links')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->dropColumn('drive_links');
            });
        }
    }
};
