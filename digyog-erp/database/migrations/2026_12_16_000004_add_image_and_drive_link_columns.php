<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('employees') && !Schema::hasColumn('employees', 'image_path')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('image_path')->nullable()->after('avatar_color');
            });
        }

        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (!Schema::hasColumn('projects', 'image_path')) {
                    $table->string('image_path')->nullable()->after('tech_stack');
                }
                if (!Schema::hasColumn('projects', 'drive_link')) {
                    $table->string('drive_link', 500)->nullable()->after('image_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'image_path')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('image_path');
            });
        }

        if (Schema::hasTable('projects')) {
            Schema::table('projects', function (Blueprint $table) {
                if (Schema::hasColumn('projects', 'drive_link')) {
                    $table->dropColumn('drive_link');
                }
                if (Schema::hasColumn('projects', 'image_path')) {
                    $table->dropColumn('image_path');
                }
            });
        }
    }
};
