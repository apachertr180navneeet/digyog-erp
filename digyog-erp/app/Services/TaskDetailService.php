<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TaskDetailService
{
    public const VALID_SCOPES = ['employee', 'freelancer'];

    public const LINK_TYPES = [
        'Google Drive',
        'Document',
        'GitHub',
        'Figma',
        'Reference',
        'Deliverable',
        'Other',
    ];

    public static function normalizeScope(string $scope): string
    {
        $s = strtolower(trim($scope));
        abort_unless(in_array($s, self::VALID_SCOPES, true), 404, 'Invalid task type.');
        return $s;
    }

    /**
     * Validate and normalize an external URL (http/https only).
     * Returns null for empty or unsafe/invalid URLs.
     */
    public static function sanitizeUrl(?string $raw): ?string
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return null;
        }
        if (!preg_match('~^https?://~i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = trim((string) parse_url($url, PHP_URL_HOST));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }
        return substr($url, 0, 500);
    }

    public static function detectLinkType(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        if (str_contains($host, 'drive.google.com')) return 'Google Drive';
        if (str_contains($host, 'docs.google.com') || preg_match('/\.(pdf|doc|docx|xls|xlsx|ppt|pptx)$/', $path)) return 'Document';
        if (str_contains($host, 'github.com') || str_contains($host, 'gitlab.com') || str_contains($host, 'bitbucket.org')) return 'GitHub';
        if (str_contains($host, 'figma.com')) return 'Figma';
        return 'Reference';
    }

    public static function linkTypeMeta(string $type): array
    {
        return match ($type) {
            'Google Drive' => ['icon' => 'bi-folder2-open', 'tone' => 'primary'],
            'Document' => ['icon' => 'bi-file-earmark-text', 'tone' => 'info'],
            'GitHub' => ['icon' => 'bi-github', 'tone' => 'dark'],
            'Figma' => ['icon' => 'bi-palette', 'tone' => 'warning'],
            'Deliverable' => ['icon' => 'bi-check2-circle', 'tone' => 'success'],
            'Other' => ['icon' => 'bi-globe2', 'tone' => 'secondary'],
            default => ['icon' => 'bi-link-45deg', 'tone' => 'primary'],
        };
    }

    public static function canManageTask(User $user, string $scope): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }
        if ($scope === 'employee') {
            return $user->hasPermission('tasks.manage');
        }
        return $user->hasPermission('settings.manage') || $user->hasPermission('freelancers.manage');
    }

    /**
     * Fetch a task record for viewing and enforce role-based authorization.
     */
    public static function authorizeAndFindTask(User $user, string $scope, int $taskId): object
    {
        $scope = self::normalizeScope($scope);

        if ($scope === 'employee') {
            $task = DB::table('tasks')->where('id', $taskId)->first();
            abort_if(!$task, 404, 'Task not found.');

            if (!self::canManageTask($user, 'employee')) {
                abort_unless($user->hasPermission('tasks.view'), 403, 'You do not have permission to view this task.');
                if ($user->roleSlug() === 'employee') {
                    $emp = $user->employee();
                    abort_unless($emp && (int) $task->assignee_id === (int) $emp->id, 403, 'You can only view tasks assigned to you.');
                }
            }
            return $task;
        }

        $task = DB::table('freelancer_tasks')->where('id', $taskId)->first();
        abort_if(!$task, 404, 'Freelance task not found.');

        if (!self::canManageTask($user, 'freelancer')) {
            abort_unless($user->hasRole('freelancer') || $user->hasPermission('freelancer.portal'), 403, 'Access denied.');
            $frl = $user->freelancer();
            abort_unless($frl && (int) $task->freelancer_id === (int) $frl->id, 403, 'You can only view tasks assigned to you.');
        }

        return $task;
    }

    public static function logActivity(string $scope, int $taskId, ?int $userId, string $action, string $description, ?array $meta = null): void
    {
        if (!Schema::hasTable('task_activity_logs')) {
            return;
        }
        DB::table('task_activity_logs')->insert([
            'task_scope' => $scope,
            'task_id' => $taskId,
            'user_id' => $userId,
            'action' => substr($action, 0, 60),
            'description' => $description,
            'meta' => $meta ? json_encode($meta) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Keep legacy freelancer_tasks.drive_links JSON synced with task_resource_links
     * so listing badges automatically reflect added/edited/deleted links without duplicating records.
     */
    public static function syncFreelancerDriveLinksJson(int $freelancerTaskId): void
    {
        if (!Schema::hasTable('task_resource_links') || !Schema::hasColumn('freelancer_tasks', 'drive_links')) {
            return;
        }
        $urls = DB::table('task_resource_links')
            ->where('task_scope', 'freelancer')
            ->where('task_id', $freelancerTaskId)
            ->where('is_completed_work', false)
            ->orderBy('id')
            ->pluck('url')
            ->values()
            ->all();

        DB::table('freelancer_tasks')
            ->where('id', $freelancerTaskId)
            ->update([
                'drive_links' => !empty($urls) ? json_encode($urls) : null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Extract non-empty Drive / reference URLs from a task request (shared by Employee & Freelancer forms).
     */
    public static function extractDriveLinks(Request $request): array
    {
        $raw = $request->input('drive_links', []);
        if (!is_array($raw)) {
            $raw = [];
        }
        $links = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $raw), fn ($v) => $v !== ''));
        if (empty($links) && $single = trim((string) $request->input('drive_link', ''))) {
            $links = [$single];
        }
        return $links;
    }

    /**
     * Fetch task resource link URLs grouped by task ID in one query (non-deliverable links only).
     */
    public static function getDriveLinksMap(string $scope, array $taskIds): array
    {
        if (empty($taskIds) || !Schema::hasTable('task_resource_links')) {
            return [];
        }
        $scope = self::normalizeScope($scope);
        $rows = DB::table('task_resource_links')
            ->where('task_scope', $scope)
            ->where('is_completed_work', false)
            ->whereIn('task_id', array_values(array_unique(array_map('intval', $taskIds))))
            ->orderBy('id')
            ->get(['task_id', 'url']);

        $map = [];
        foreach ($rows as $r) {
            $safe = self::sanitizeUrl((string) $r->url);
            if ($safe) {
                $map[(int) $r->task_id][] = $safe;
            }
        }
        return $map;
    }

    /**
     * Attach $task->drive_links array onto a list/collection of task records (no extra DB columns needed).
     */
    public static function attachDriveLinks(string $scope, iterable $tasks): void
    {
        $ids = [];
        foreach ($tasks as $t) {
            if (isset($t->id)) {
                $ids[] = (int) $t->id;
            }
        }
        $map = self::getDriveLinksMap($scope, $ids);
        foreach ($tasks as $t) {
            $urls = $map[(int) ($t->id ?? 0)] ?? [];
            $t->drive_links = !empty($urls) ? $urls : null;
        }
    }

    /**
     * Sync an array of Drive / reference URLs into task_resource_links for either Employee or Freelancer tasks.
     * Existing metadata (title, description, type) is preserved for unchanged URLs.
     * When $replaceAll is true, non-deliverable URLs omitted from $urls are removed.
     */
    public static function syncTaskDriveLinks(string $scope, int $taskId, ?int $projectId, array $urls, ?int $userId, bool $replaceAll = false): void
    {
        if (!Schema::hasTable('task_resource_links')) {
            return;
        }
        $scope = self::normalizeScope($scope);

        $clean = [];
        foreach ($urls as $raw) {
            $safe = self::sanitizeUrl((string) $raw);
            if ($safe && !in_array($safe, $clean, true)) {
                $clean[] = $safe;
            }
        }

        $existingRows = DB::table('task_resource_links')
            ->where('task_scope', $scope)
            ->where('task_id', $taskId)
            ->where('is_completed_work', false)
            ->get(['id', 'url', 'project_id']);

        $existingByUrl = [];
        $idsToDelete = [];
        foreach ($existingRows as $row) {
            $existingByUrl[$row->url] = $row;
            if ($replaceAll && !in_array($row->url, $clean, true)) {
                $idsToDelete[] = (int) $row->id;
            } elseif ($projectId !== null && (int) ($row->project_id ?? 0) !== $projectId) {
                DB::table('task_resource_links')->where('id', $row->id)->update([
                    'project_id' => $projectId,
                    'updated_at' => now(),
                ]);
            }
        }

        if (!empty($idsToDelete)) {
            DB::table('task_resource_links')->whereIn('id', $idsToDelete)->delete();
        }

        $now = now();
        foreach ($clean as $idx => $url) {
            if (!isset($existingByUrl[$url])) {
                $type = self::detectLinkType($url);
                DB::table('task_resource_links')->insert([
                    'task_scope' => $scope,
                    'task_id' => $taskId,
                    'project_id' => $projectId,
                    'title' => count($clean) > 1 ? "{$type} Link " . ($idx + 1) : "{$type} Link",
                    'url' => $url,
                    'description' => null,
                    'link_type' => $type,
                    'is_completed_work' => false,
                    'added_by' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if ($scope === 'freelancer') {
            self::syncFreelancerDriveLinksJson($taskId);
        }
    }

    /**
     * Sync an array of Drive URLs into task_resource_links for a freelancer task
     * (backward-compatible wrapper used by assignTask / updateTask / storePortalTask).
     */
    public static function syncUrlsIntoResourceLinks(int $freelancerTaskId, ?int $projectId, array $urls, ?int $userId): void
    {
        self::syncTaskDriveLinks('freelancer', $freelancerTaskId, $projectId, $urls, $userId, false);
    }

    public static function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
