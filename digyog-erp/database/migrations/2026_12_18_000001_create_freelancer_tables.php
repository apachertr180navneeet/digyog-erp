<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('freelancers')) {
            Schema::create('freelancers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('freelancer_code', 20)->unique();
                $table->string('first_name', 100);
                $table->string('last_name', 100)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('specialization', 120)->nullable();
                $table->string('skills', 500)->nullable();
                $table->decimal('default_rate', 12, 2)->default(0);
                $table->string('rate_type', 20)->default('Fixed');
                $table->string('upi_id', 120)->nullable();
                $table->string('bank_details', 500)->nullable();
                $table->string('portfolio_link', 500)->nullable();
                $table->string('address', 500)->nullable();
                $table->date('joined_date')->nullable();
                $table->string('status', 30)->default('Active');
                $table->string('avatar_color', 20)->default('#2563EB');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('freelancer_projects')) {
            Schema::create('freelancer_projects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('freelancer_id')->constrained('freelancers')->cascadeOnDelete();
                $table->string('project_code', 30)->unique();
                $table->string('project_name', 180);
                $table->string('client_name', 180)->nullable();
                $table->string('drive_link', 500)->nullable();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('role_title', 120)->nullable();
                $table->text('scope_notes')->nullable();
                $table->string('payment_type', 20)->default('Fixed');
                $table->decimal('agreed_amount', 12, 2)->default(0);
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->string('payment_status', 20)->default('Pending');
                $table->string('work_status', 30)->default('Assigned');
                $table->date('assigned_date')->nullable();
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('freelancer_payments')) {
            Schema::create('freelancer_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('freelancer_project_id')->constrained('freelancer_projects')->cascadeOnDelete();
                $table->foreignId('freelancer_id')->constrained('freelancers')->cascadeOnDelete();
                $table->decimal('amount', 12, 2);
                $table->date('payment_date');
                $table->string('payment_method', 40)->default('Bank Transfer');
                $table->string('transaction_ref', 120)->nullable();
                $table->string('notes', 255)->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Ensure Freelancer Role exists
        $now = now();
        $freelancerRoleId = DB::table('roles')->where('slug', 'freelancer')->value('id');
        if (!$freelancerRoleId) {
            $freelancerRoleId = DB::table('roles')->insertGetId([
                'name' => 'Freelancer',
                'slug' => 'freelancer',
                'description' => 'External freelancer with access to assigned projects and payment details.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Ensure Freelancer Permissions exist
        $perms = [
            ['module' => 'Freelancers', 'name' => 'View Freelancers', 'slug' => 'freelancers.view'],
            ['module' => 'Freelancers', 'name' => 'Manage Freelancers & Payments', 'slug' => 'freelancers.manage'],
            ['module' => 'Freelancers', 'name' => 'Freelancer Portal Access', 'slug' => 'freelancer.portal'],
        ];

        $permIds = [];
        foreach ($perms as $p) {
            $pid = DB::table('permissions')->where('slug', $p['slug'])->value('id');
            if (!$pid) {
                $pid = DB::table('permissions')->insertGetId(array_merge($p, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
            $permIds[$p['slug']] = $pid;
        }

        // Grant freelancer.portal to freelancer role
        if ($freelancerRoleId && isset($permIds['freelancer.portal'])) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $freelancerRoleId,
                'permission_id' => $permIds['freelancer.portal'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Grant freelancers.view and freelancers.manage to admin role
        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');
        if ($adminRoleId) {
            foreach (['freelancers.view', 'freelancers.manage'] as $slug) {
                if (isset($permIds[$slug])) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id' => $adminRoleId,
                        'permission_id' => $permIds[$slug],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('freelancer_payments');
        Schema::dropIfExists('freelancer_projects');
        Schema::dropIfExists('freelancers');
    }
};
