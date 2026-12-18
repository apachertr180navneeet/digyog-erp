<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('freelancer_projects') && !Schema::hasColumn('freelancer_projects', 'qty')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->unsignedInteger('qty')->default(1)->after('payment_type');
            });
        }

        if (Schema::hasTable('freelancer_tasks') && !Schema::hasColumn('freelancer_tasks', 'qty')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->unsignedInteger('qty')->default(1)->after('priority');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('freelancer_projects') && Schema::hasColumn('freelancer_projects', 'qty')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->dropColumn('qty');
            });
        }

        if (Schema::hasTable('freelancer_tasks') && Schema::hasColumn('freelancer_tasks', 'qty')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->dropColumn('qty');
            });
        }
    }
};
