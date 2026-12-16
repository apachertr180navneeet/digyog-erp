<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('attendance_days')) {
            Schema::table('attendance_days', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_days', 'entry_type')) {
                    $table->string('entry_type', 20)->default('Auto')->after('crosses_midnight');
                }
                if (!Schema::hasColumn('attendance_days', 'source')) {
                    $table->string('source', 30)->default('Web')->after('entry_type');
                }
                if (!Schema::hasColumn('attendance_days', 'remarks')) {
                    $table->text('remarks')->nullable()->after('source');
                }
                if (!Schema::hasColumn('attendance_days', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('remarks')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('attendance_corrections')) {
            Schema::table('attendance_corrections', function (Blueprint $table) {
                if (!Schema::hasColumn('attendance_corrections', 'requested_status')) {
                    $table->string('requested_status', 30)->nullable()->after('issue_type');
                }
                if (!Schema::hasColumn('attendance_corrections', 'requested_break_minutes')) {
                    $table->unsignedInteger('requested_break_minutes')->default(0)->after('requested_check_out');
                }
            });
        }

        if (!Schema::hasTable('attendance_audit_logs')) {
            Schema::create('attendance_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_day_id')->nullable()->constrained('attendance_days')->nullOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->timestamp('previous_check_in')->nullable();
                $table->timestamp('previous_check_out')->nullable();
                $table->string('previous_status', 30)->nullable();
                $table->unsignedInteger('previous_break_minutes')->default(0);
                $table->timestamp('updated_check_in')->nullable();
                $table->timestamp('updated_check_out')->nullable();
                $table->string('updated_status', 30);
                $table->unsignedInteger('updated_break_minutes')->default(0);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason');
                $table->string('source', 30)->default('Manual');
                $table->string('action_type', 30)->default('Manual Entry');
                $table->timestamps();
            });
        }

        // Seed granular attendance permissions if permissions table exists
        if (Schema::hasTable('permissions')) {
            $now = now();
            $perms = [
                ['module' => 'Attendance', 'name' => 'Add / Edit Manual Attendance', 'slug' => 'attendance.manage'],
                ['module' => 'Attendance', 'name' => 'Approve / Reject Attendance Requests', 'slug' => 'attendance.approve'],
                ['module' => 'Attendance', 'name' => 'View Attendance Audit History', 'slug' => 'attendance.audit'],
                ['module' => 'Attendance', 'name' => 'Submit Missed Attendance Request', 'slug' => 'attendance.request'],
            ];

            foreach ($perms as $p) {
                DB::table('permissions')->updateOrInsert(
                    ['slug' => $p['slug']],
                    ['module' => $p['module'], 'name' => $p['name'], 'updated_at' => $now, 'created_at' => $now]
                );
            }

            if (Schema::hasTable('roles') && Schema::hasTable('role_permissions')) {
                $permIds = DB::table('permissions')->whereIn('slug', array_column($perms, 'slug'))->pluck('id', 'slug');
                $roles = DB::table('roles')->pluck('id', 'slug');

                $grant = function (string $roleSlug, array $slugs) use ($roles, $permIds, $now) {
                    $rid = $roles[$roleSlug] ?? null;
                    if (!$rid) return;
                    foreach ($slugs as $slug) {
                        $pid = $permIds[$slug] ?? null;
                        if ($pid) {
                            DB::table('role_permissions')->updateOrInsert(
                                ['role_id' => $rid, 'permission_id' => $pid],
                                ['created_at' => $now, 'updated_at' => $now]
                            );
                        }
                    }
                };

                $grant('hr', ['attendance.manage', 'attendance.approve', 'attendance.audit', 'attendance.request']);
                $grant('manager', ['attendance.approve', 'attendance.request']);
                $grant('employee', ['attendance.request']);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_audit_logs');

        if (Schema::hasTable('attendance_corrections')) {
            Schema::table('attendance_corrections', function (Blueprint $table) {
                if (Schema::hasColumn('attendance_corrections', 'requested_break_minutes')) {
                    $table->dropColumn('requested_break_minutes');
                }
                if (Schema::hasColumn('attendance_corrections', 'requested_status')) {
                    $table->dropColumn('requested_status');
                }
            });
        }

        if (Schema::hasTable('attendance_days')) {
            Schema::table('attendance_days', function (Blueprint $table) {
                if (Schema::hasColumn('attendance_days', 'updated_by')) {
                    $table->dropConstrainedForeignId('updated_by');
                }
                foreach (['remarks', 'source', 'entry_type'] as $col) {
                    if (Schema::hasColumn('attendance_days', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
