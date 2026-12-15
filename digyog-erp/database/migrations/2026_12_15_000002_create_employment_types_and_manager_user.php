<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('employment_types')) {
            Schema::create('employment_types', function (Blueprint $table) {
                $table->id();
                $table->string('name', 60)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            foreach (['Full-Time', 'Part-Time', 'Contract', 'Intern', 'Probation'] as $t) {
                DB::table('employment_types')->insert([
                    'name' => $t,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasColumn('employees', 'manager_user_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->foreignId('manager_user_id')->nullable()->after('manager_id')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'manager_user_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropConstrainedForeignId('manager_user_id');
            });
        }
        Schema::dropIfExists('employment_types');
    }
};
