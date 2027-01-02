<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Optional columns on existing employee tasks table
        if (Schema::hasTable('tasks')) {
            Schema::table('tasks', function (Blueprint $table) {
                if (!Schema::hasColumn('tasks', 'instructions')) {
                    $table->text('instructions')->nullable()->after('description');
                }
                if (!Schema::hasColumn('tasks', 'notes')) {
                    $table->text('notes')->nullable()->after('instructions');
                }
                if (!Schema::hasColumn('tasks', 'completion_report')) {
                    $table->text('completion_report')->nullable()->after('manager_feedback');
                }
            });
        }

        // 2. Optional columns on existing freelancer_tasks table
        if (Schema::hasTable('freelancer_tasks')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                if (!Schema::hasColumn('freelancer_tasks', 'instructions')) {
                    $table->text('instructions')->nullable()->after('description');
                }
                if (!Schema::hasColumn('freelancer_tasks', 'notes')) {
                    $table->text('notes')->nullable()->after('instructions');
                }
                if (!Schema::hasColumn('freelancer_tasks', 'estimated_hours')) {
                    $table->decimal('estimated_hours', 8, 2)->default(0)->after('due_date');
                }
                if (!Schema::hasColumn('freelancer_tasks', 'completion_report')) {
                    $table->text('completion_report')->nullable()->after('completed_at');
                }
            });
        }

        // 3. Tag existing task_comments with comment_type (comment / progress / completion)
        if (Schema::hasTable('task_comments') && !Schema::hasColumn('task_comments', 'comment_type')) {
            Schema::table('task_comments', function (Blueprint $table) {
                $table->string('comment_type', 20)->default('comment')->after('body');
            });
        }

        // 4. Unified Task Resource Links (shared across Employee & Freelancer tasks, zero duplication)
        if (!Schema::hasTable('task_resource_links')) {
            Schema::create('task_resource_links', function (Blueprint $table) {
                $table->id();
                $table->string('task_scope', 20); // 'employee' (tasks) | 'freelancer' (freelancer_tasks)
                $table->unsignedBigInteger('task_id');
                $table->unsignedBigInteger('project_id')->nullable();
                $table->string('title', 160);
                $table->string('url', 500);
                $table->text('description')->nullable();
                $table->string('link_type', 40)->default('Reference'); // Google Drive, Document, GitHub, Figma, Reference, Deliverable, Other
                $table->boolean('is_completed_work')->default(false);
                $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['task_scope', 'task_id'], 'idx_trl_scope_task');
            });
        }

        // 5. Unified Task Attachments & Documents
        if (!Schema::hasTable('task_attachments')) {
            Schema::create('task_attachments', function (Blueprint $table) {
                $table->id();
                $table->string('task_scope', 20); // 'employee' | 'freelancer'
                $table->unsignedBigInteger('task_id');
                $table->string('original_name', 255);
                $table->string('file_path', 500);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['task_scope', 'task_id'], 'idx_ta_scope_task');
            });
        }

        // 6. Checklist Subtasks (used alongside existing tasks.parent_task_id child tasks)
        if (!Schema::hasTable('task_subtasks')) {
            Schema::create('task_subtasks', function (Blueprint $table) {
                $table->id();
                $table->string('task_scope', 20); // 'employee' | 'freelancer'
                $table->unsignedBigInteger('task_id');
                $table->string('title', 255);
                $table->boolean('is_completed')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['task_scope', 'task_id'], 'idx_ts_scope_task');
            });
        }

        // 7. Freelancer Task Comments & Updates (employee tasks continue using existing task_comments)
        if (!Schema::hasTable('freelancer_task_comments')) {
            Schema::create('freelancer_task_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('freelancer_task_id')->constrained('freelancer_tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->string('comment_type', 20)->default('comment'); // comment, progress, completion
                $table->timestamps();
            });
        }

        // 8. Unified Task Activity History
        if (!Schema::hasTable('task_activity_logs')) {
            Schema::create('task_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('task_scope', 20); // 'employee' | 'freelancer'
                $table->unsignedBigInteger('task_id');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 60);
                $table->text('description');
                $table->json('meta')->nullable();
                $table->timestamps();
                $table->index(['task_scope', 'task_id'], 'idx_tal_scope_task');
            });
        }

        // 9. Backfill existing freelancer_tasks.drive_links into task_resource_links (idempotent, no duplicates)
        if (Schema::hasTable('freelancer_tasks') && Schema::hasTable('task_resource_links')) {
            $now = now();
            $frlTasks = DB::table('freelancer_tasks')
                ->whereNotNull('drive_links')
                ->get(['id', 'freelancer_project_id', 'assigned_by', 'drive_links']);

            foreach ($frlTasks as $ft) {
                $arr = json_decode((string) $ft->drive_links, true);
                if (!is_array($arr)) {
                    continue;
                }
                foreach ($arr as $i => $rawUrl) {
                    $url = trim((string) $rawUrl);
                    if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                        continue;
                    }
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                    if (!in_array($scheme, ['http', 'https'], true)) {
                        continue;
                    }
                    $exists = DB::table('task_resource_links')
                        ->where('task_scope', 'freelancer')
                        ->where('task_id', $ft->id)
                        ->where('url', $url)
                        ->exists();
                    if ($exists) {
                        continue;
                    }
                    $type = self::detectType($url);
                    DB::table('task_resource_links')->insert([
                        'task_scope' => 'freelancer',
                        'task_id' => $ft->id,
                        'project_id' => $ft->freelancer_project_id,
                        'title' => count($arr) > 1 ? "{$type} Link " . ($i + 1) : "{$type} Link",
                        'url' => $url,
                        'description' => null,
                        'link_type' => $type,
                        'is_completed_work' => false,
                        'added_by' => $ft->assigned_by,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    private static function detectType(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (str_contains($host, 'drive.google.com')) return 'Google Drive';
        if (str_contains($host, 'docs.google.com')) return 'Document';
        if (str_contains($host, 'github.com') || str_contains($host, 'gitlab.com')) return 'GitHub';
        if (str_contains($host, 'figma.com')) return 'Figma';
        return 'Reference';
    }

    public function down(): void
    {
        Schema::dropIfExists('task_activity_logs');
        Schema::dropIfExists('freelancer_task_comments');
        Schema::dropIfExists('task_subtasks');
        Schema::dropIfExists('task_attachments');
        Schema::dropIfExists('task_resource_links');

        if (Schema::hasTable('task_comments') && Schema::hasColumn('task_comments', 'comment_type')) {
            Schema::table('task_comments', function (Blueprint $table) {
                $table->dropColumn('comment_type');
            });
        }
        if (Schema::hasTable('freelancer_tasks')) {
            Schema::table('freelancer_tasks', function (Blueprint $table) {
                foreach (['completion_report', 'estimated_hours', 'notes', 'instructions'] as $col) {
                    if (Schema::hasColumn('freelancer_tasks', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('tasks')) {
            Schema::table('tasks', function (Blueprint $table) {
                foreach (['completion_report', 'notes', 'instructions'] as $col) {
                    if (Schema::hasColumn('tasks', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
