<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('freelancer_categories')) {
            Schema::create('freelancer_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('category_type', 20)->default('Both');
                $table->decimal('default_payment', 12, 2)->default(0);
                $table->string('payment_type', 20)->default('Fixed');
                $table->string('color', 20)->default('#2563EB');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('freelancer_projects') && !Schema::hasColumn('freelancer_projects', 'freelancer_category_id')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->foreignId('freelancer_category_id')->nullable()->after('freelancer_id')->constrained('freelancer_categories')->nullOnDelete();
            });
        }

        if (Schema::hasTable('freelancer_tasks') && !Schema::hasColumn('freelancer_tasks', 'freelancer_category_id')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->foreignId('freelancer_category_id')->nullable()->after('freelancer_project_id')->constrained('freelancer_categories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('freelancer_tasks') && Schema::hasColumn('freelancer_tasks', 'freelancer_category_id')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                $table->dropConstrainedForeignId('freelancer_category_id');
            });
        }
        if (Schema::hasTable('freelancer_projects') && Schema::hasColumn('freelancer_projects', 'freelancer_category_id')) {
            Schema::table('freelancer_projects', function (Blueprint $table) {
                $table->dropConstrainedForeignId('freelancer_category_id');
            });
        }
        Schema::dropIfExists('freelancer_categories');
    }
};
