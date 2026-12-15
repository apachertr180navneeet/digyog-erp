<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('task_categories')) {
            Schema::create('task_categories', function (Blueprint $table) {
                $table->id();
                $table->string('code', 20)->unique();
                $table->string('name', 80)->unique();
                $table->string('color', 20)->default('#2563EB');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            foreach ([
                ['CAT-01', 'Feature', '#2563EB'],
                ['CAT-02', 'Bug Fix', '#DC2626'],
                ['CAT-03', 'UI/UX Design', '#4F46E5'],
                ['CAT-04', 'Testing / QA', '#16A34A'],
                ['CAT-05', 'DevOps / Deployment', '#F59E0B'],
            ] as [$code, $name, $color]) {
                DB::table('task_categories')->insert([
                    'code' => $code, 'name' => $name, 'color' => $color,
                    'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasColumn('tasks', 'category_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->foreignId('category_id')->nullable()->after('project_id')->constrained('task_categories')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tasks', 'category_id')) {
            Schema::table('tasks', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }
        Schema::dropIfExists('task_categories');
    }
};
