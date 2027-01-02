<?php

namespace App\Http\Controllers;

use App\Services\TaskDetailService;
use App\Support\Notify;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class TaskDetailController extends Controller
{
    public function showEmployeeTask(int $id)
    {
        return $this->renderDetail('employee', $id);
    }

    public function showFreelancerTask(int $id)
    {
        return $this->renderDetail('freelancer', $id);
    }

    private function renderDetail(string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        $rawTask = TaskDetailService::authorizeAndFindTask($user, $scope, $id);
        $canManage = TaskDetailService::canManageTask($user, $scope);

        $projectResources = collect();
        $childTasks = collect();
        $carryForwards = collect();
        $dailyReports = collect();
        $timeLogs = collect();
        $comments = collect();

        if ($scope === 'employee') {
            $row = DB::table('tasks')
                ->join('projects', 'tasks.project_id', '=', 'projects.id')
                ->leftJoin('task_categories', 'tasks.category_id', '=', 'task_categories.id')
                ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
                ->leftJoin('users as creator', 'tasks.created_by', '=', 'creator.id')
                ->where('tasks.id', $id)
                ->select(
                    'tasks.*',
                    'projects.code as project_code',
                    'projects.name as project_name',
                    'projects.drive_link as project_drive_link',
                    'task_categories.name as category_name',
                    'task_categories.color as category_color',
                    'employees.employee_code as assignee_code',
                    'employees.avatar_color as assignee_avatar_color',
                    DB::raw("TRIM(CONCAT(COALESCE(employees.first_name,''),' ',COALESCE(employees.last_name,''))) as assignee_name"),
                    'creator.name as created_by_name'
                )
                ->firstOrFail();

            $task = (object) [
                'id' => $row->id,
                'scope' => 'employee',
                'code' => $row->code,
                'title' => $row->title,
                'project_id' => $row->project_id,
                'project_code' => $row->project_code,
                'project_name' => $row->project_name,
                'category_name' => $row->category_name,
                'category_color' => $row->category_color ?: '#2563EB',
                'assignee_name' => $row->assignee_name ?: 'Unassigned',
                'assignee_code' => $row->assignee_code,
                'created_by_name' => $row->created_by_name ?: '—',
                'priority' => $row->priority,
                'status' => $row->status,
                'task_type' => $row->task_type ?? 'Feature',
                'start_date' => $row->start_date,
                'due_date' => $row->due_date,
                'completed_at' => $row->completed_at ?? null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
                'estimated_hours' => (float) ($row->estimated_hours ?? 0),
                'actual_hours' => (float) ($row->actual_hours ?? 0),
                'description' => $row->description ?? '',
                'instructions' => $row->instructions ?? '',
                'notes' => $row->notes ?? '',
                'completion_report' => $row->completion_report ?? '',
                'manager_feedback' => $row->manager_feedback ?? '',
                'review_status' => $row->review_status ?? null,
                'carry_forward_count' => (int) ($row->carry_forward_count ?? 0),
                'agreed_amount' => null,
                'paid_amount' => null,
                'payment_status' => null,
                'qty' => null,
                'status_action_url' => route('tasks.status', $row->id),
                'status_field_name' => 'status',
                'status_options' => ['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed', 'On Hold'],
                'back_url' => route('tasks.index'),
                'back_label' => 'Back to Tasks',
            ];

            if (!empty($row->project_drive_link)) {
                $safe = TaskDetailService::sanitizeUrl($row->project_drive_link);
                if ($safe) {
                    $projectResources->push((object) [
                        'title' => "Project Drive — {$row->project_name}",
                        'url' => $safe,
                        'link_type' => TaskDetailService::detectLinkType($safe),
                        'source_label' => 'Project Resource',
                    ]);
                }
            }

            $childTasks = DB::table('tasks')
                ->leftJoin('employees', 'tasks.assignee_id', '=', 'employees.id')
                ->where('tasks.parent_task_id', $id)
                ->select(
                    'tasks.id',
                    'tasks.code',
                    'tasks.title',
                    'tasks.status',
                    'tasks.priority',
                    'tasks.due_date',
                    DB::raw("TRIM(CONCAT(COALESCE(employees.first_name,''),' ',COALESCE(employees.last_name,''))) as assignee_name")
                )
                ->orderBy('tasks.id')
                ->get();

            if (Schema::hasTable('task_carry_forwards')) {
                $carryForwards = DB::table('task_carry_forwards')
                    ->leftJoin('users', 'task_carry_forwards.approved_by', '=', 'users.id')
                    ->where('task_carry_forwards.task_id', $id)
                    ->select('task_carry_forwards.*', 'users.name as approved_by_name')
                    ->orderByDesc('task_carry_forwards.id')
                    ->get();
            }

            if (Schema::hasTable('daily_reports') && Schema::hasColumn('daily_reports', 'task_id')) {
                $dailyReports = DB::table('daily_reports')
                    ->join('employees', 'daily_reports.employee_id', '=', 'employees.id')
                    ->where('daily_reports.task_id', $id)
                    ->select(
                        'daily_reports.*',
                        DB::raw("TRIM(CONCAT(COALESCE(employees.first_name,''),' ',COALESCE(employees.last_name,''))) as employee_name")
                    )
                    ->orderByDesc('daily_reports.report_date')
                    ->limit(20)
                    ->get();
            }

            if (Schema::hasTable('time_entries')) {
                $timeLogs = DB::table('time_entries')
                    ->join('employees', 'time_entries.employee_id', '=', 'employees.id')
                    ->where('time_entries.task_id', $id)
                    ->select(
                        'time_entries.*',
                        DB::raw("TRIM(CONCAT(COALESCE(employees.first_name,''),' ',COALESCE(employees.last_name,''))) as employee_name")
                    )
                    ->orderByDesc('time_entries.id')
                    ->limit(15)
                    ->get();
            }

            if (Schema::hasTable('task_comments')) {
                $comments = DB::table('task_comments')
                    ->join('users', 'task_comments.user_id', '=', 'users.id')
                    ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
                    ->where('task_comments.task_id', $id)
                    ->select('task_comments.*', 'users.name as user_name', 'roles.name as role_name')
                    ->orderByDesc('task_comments.id')
                    ->get();
            }
        } else {
            $row = DB::table('freelancer_tasks')
                ->join('freelancers', 'freelancer_tasks.freelancer_id', '=', 'freelancers.id')
                ->leftJoin('freelancer_projects', 'freelancer_tasks.freelancer_project_id', '=', 'freelancer_projects.id')
                ->leftJoin('freelancer_categories', 'freelancer_tasks.freelancer_category_id', '=', 'freelancer_categories.id')
                ->leftJoin('users as assigner', 'freelancer_tasks.assigned_by', '=', 'assigner.id')
                ->where('freelancer_tasks.id', $id)
                ->select(
                    'freelancer_tasks.*',
                    'freelancers.freelancer_code',
                    'freelancers.first_name',
                    'freelancers.last_name',
                    'freelancers.avatar_color as assignee_avatar_color',
                    'freelancer_projects.project_code',
                    'freelancer_projects.project_name',
                    'freelancer_projects.drive_link as project_drive_link',
                    'freelancer_projects.drive_links as project_drive_links',
                    'freelancer_categories.name as category_name',
                    'freelancer_categories.color as category_color',
                    'assigner.name as created_by_name'
                )
                ->firstOrFail();

            $statusActionUrl = $user->hasRole('freelancer')
                ? route('freelancer.portal.task-status', $row->id)
                : null;

            $task = (object) [
                'id' => $row->id,
                'scope' => 'freelancer',
                'code' => $row->task_code,
                'title' => $row->task_title,
                'project_id' => $row->freelancer_project_id,
                'project_code' => $row->project_code,
                'project_name' => $row->project_name ?: 'Standalone Task',
                'category_name' => $row->category_name,
                'category_color' => $row->category_color ?: '#2563EB',
                'assignee_name' => trim($row->first_name . ' ' . ($row->last_name ?? '')),
                'assignee_code' => $row->freelancer_code,
                'created_by_name' => $row->created_by_name ?: '—',
                'priority' => $row->priority,
                'status' => $row->work_status,
                'task_type' => 'Freelance Task',
                'start_date' => $row->assigned_date,
                'due_date' => $row->due_date,
                'completed_at' => $row->completed_at ?? null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
                'estimated_hours' => (float) ($row->estimated_hours ?? 0),
                'actual_hours' => 0.0,
                'description' => $row->description ?? '',
                'instructions' => $row->instructions ?? '',
                'notes' => $row->notes ?? '',
                'completion_report' => $row->completion_report ?? '',
                'manager_feedback' => '',
                'review_status' => null,
                'carry_forward_count' => 0,
                'agreed_amount' => (float) ($row->agreed_amount ?? 0),
                'paid_amount' => (float) ($row->paid_amount ?? 0),
                'payment_status' => $row->payment_status ?? 'Pending',
                'qty' => (int) ($row->qty ?? 1),
                'status_action_url' => $statusActionUrl,
                'status_field_name' => 'work_status',
                'status_options' => ['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'],
                'back_url' => $canManage ? route('freelancers.tasks') : route('freelancer.portal'),
                'back_label' => $canManage ? 'Back to Freelance Tasks' : 'Back to My Portal',
                'legacy_drive_links' => $row->drive_links ?? null,
            ];

            $projUrls = [];
            if (!empty($row->project_drive_links)) {
                $decoded = json_decode((string) $row->project_drive_links, true);
                if (is_array($decoded)) {
                    $projUrls = $decoded;
                }
            }
            if (!empty($row->project_drive_link)) {
                array_unshift($projUrls, $row->project_drive_link);
            }
            $seenProj = [];
            foreach ($projUrls as $idx => $pUrl) {
                $safe = TaskDetailService::sanitizeUrl((string) $pUrl);
                if ($safe && !isset($seenProj[$safe])) {
                    $seenProj[$safe] = true;
                    $projectResources->push((object) [
                        'title' => count($projUrls) > 1 ? "Project Resource " . ($idx + 1) : "Project Resource — {$row->project_name}",
                        'url' => $safe,
                        'link_type' => TaskDetailService::detectLinkType($safe),
                        'source_label' => 'Project Resource',
                    ]);
                }
            }

            if (Schema::hasTable('freelancer_task_comments')) {
                $comments = DB::table('freelancer_task_comments')
                    ->join('users', 'freelancer_task_comments.user_id', '=', 'users.id')
                    ->leftJoin('roles', 'users.role_id', '=', 'roles.id')
                    ->where('freelancer_task_comments.freelancer_task_id', $id)
                    ->select('freelancer_task_comments.*', 'users.name as user_name', 'roles.name as role_name')
                    ->orderByDesc('freelancer_task_comments.id')
                    ->get();
            }
        }

        // Load unified Resource Links
        $links = collect();
        if (Schema::hasTable('task_resource_links')) {
            $links = DB::table('task_resource_links')
                ->leftJoin('users', 'task_resource_links.added_by', '=', 'users.id')
                ->where('task_resource_links.task_scope', $scope)
                ->where('task_resource_links.task_id', $id)
                ->select('task_resource_links.*', 'users.name as added_by_name')
                ->orderBy('task_resource_links.is_completed_work')
                ->orderByDesc('task_resource_links.id')
                ->get()
                ->filter(fn ($l) => TaskDetailService::sanitizeUrl($l->url) !== null)
                ->values();
        }

        // Fallback read for legacy freelancer_tasks.drive_links if not yet backfilled (zero DB duplication)
        if ($scope === 'freelancer' && !empty($task->legacy_drive_links)) {
            $existingUrls = $links->pluck('url')->all();
            $legacyArr = json_decode((string) $task->legacy_drive_links, true);
            if (is_array($legacyArr)) {
                foreach ($legacyArr as $idx => $rawUrl) {
                    $safe = TaskDetailService::sanitizeUrl((string) $rawUrl);
                    if ($safe && !in_array($safe, $existingUrls, true)) {
                        $existingUrls[] = $safe;
                        $type = TaskDetailService::detectLinkType($safe);
                        $links->push((object) [
                            'id' => null,
                            'title' => count($legacyArr) > 1 ? "{$type} Link " . ($idx + 1) : "{$type} Link",
                            'url' => $safe,
                            'description' => null,
                            'link_type' => $type,
                            'is_completed_work' => false,
                            'added_by_name' => $task->created_by_name,
                            'added_by' => null,
                            'created_at' => $task->created_at,
                        ]);
                    }
                }
            }
        }

        $resourceLinks = $links->where('is_completed_work', false)->values();
        $completedWorkLinks = $links->where('is_completed_work', true)->values();

        // Load unified Attachments
        $attachments = Schema::hasTable('task_attachments')
            ? DB::table('task_attachments')
                ->leftJoin('users', 'task_attachments.uploaded_by', '=', 'users.id')
                ->where('task_attachments.task_scope', $scope)
                ->where('task_attachments.task_id', $id)
                ->select('task_attachments.*', 'users.name as uploaded_by_name')
                ->orderByDesc('task_attachments.id')
                ->get()
            : collect();

        // Load checklist Subtasks
        $subtasks = Schema::hasTable('task_subtasks')
            ? DB::table('task_subtasks')
                ->leftJoin('users', 'task_subtasks.created_by', '=', 'users.id')
                ->where('task_subtasks.task_scope', $scope)
                ->where('task_subtasks.task_id', $id)
                ->select('task_subtasks.*', 'users.name as created_by_name')
                ->orderBy('task_subtasks.is_completed')
                ->orderBy('task_subtasks.id')
                ->get()
            : collect();

        // Load unified Activity Logs
        $activities = Schema::hasTable('task_activity_logs')
            ? DB::table('task_activity_logs')
                ->leftJoin('users', 'task_activity_logs.user_id', '=', 'users.id')
                ->where('task_activity_logs.task_scope', $scope)
                ->where('task_activity_logs.task_id', $id)
                ->select('task_activity_logs.*', 'users.name as user_name')
                ->orderByDesc('task_activity_logs.id')
                ->limit(100)
                ->get()
            : collect();

        $linkTypes = TaskDetailService::LINK_TYPES;

        return view('tasks.show', compact(
            'task',
            'scope',
            'canManage',
            'resourceLinks',
            'completedWorkLinks',
            'projectResources',
            'attachments',
            'subtasks',
            'childTasks',
            'comments',
            'activities',
            'carryForwards',
            'dailyReports',
            'timeLogs',
            'linkTypes'
        ));
    }

    public function storeLink(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        $task = TaskDetailService::authorizeAndFindTask($user, $scope, $id);
        $canManage = TaskDetailService::canManageTask($user, $scope);

        $data = $request->validate([
            'title' => 'required|string|max:160',
            'url' => 'required|string|max:500',
            'description' => 'nullable|string|max:1000',
            'link_type' => 'nullable|string|max:40',
            'is_completed_work' => 'nullable|boolean',
        ]);

        $safeUrl = TaskDetailService::sanitizeUrl($data['url']);
        if (!$safeUrl) {
            return back()->withInput()->with('error', 'Please enter a valid http/https URL.');
        }

        // Prevent duplicate URLs on the same task
        $exists = DB::table('task_resource_links')
            ->where('task_scope', $scope)
            ->where('task_id', $id)
            ->where('url', $safeUrl)
            ->exists();
        if ($exists) {
            return back()->withInput()->with('error', 'This URL is already attached to this task.');
        }

        $linkType = (!empty($data['link_type']) && in_array($data['link_type'], TaskDetailService::LINK_TYPES, true))
            ? $data['link_type']
            : TaskDetailService::detectLinkType($safeUrl);

        // Non-managers (Employees / Freelancers) submit deliverable/completed work links
        $isCompletedWork = $canManage
            ? $request->boolean('is_completed_work', false)
            : true;
        if (!$canManage && empty($data['link_type'])) {
            $linkType = 'Deliverable';
        }

        $projectId = $scope === 'employee' ? ($task->project_id ?? null) : ($task->freelancer_project_id ?? null);

        DB::table('task_resource_links')->insert([
            'task_scope' => $scope,
            'task_id' => $id,
            'project_id' => $projectId,
            'title' => trim($data['title']),
            'url' => $safeUrl,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'link_type' => $linkType,
            'is_completed_work' => $isCompletedWork,
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($scope === 'freelancer' && !$isCompletedWork) {
            TaskDetailService::syncFreelancerDriveLinksJson($id);
        }

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            $isCompletedWork ? 'Deliverable Link Added' : 'Resource Link Added',
            "Added link \"{$data['title']}\" ({$linkType})"
        );

        return back()->with('success', $isCompletedWork ? 'Completed work link added!' : 'Resource link added!');
    }

    public function updateLink(Request $request, int $linkId)
    {
        $user = Auth::user();
        $link = DB::table('task_resource_links')->where('id', $linkId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($link->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $link->task_id);

        $canManage = TaskDetailService::canManageTask($user, $scope);
        $isOwnerDeliverable = (bool) $link->is_completed_work && (int) $link->added_by === (int) $user->id;
        abort_unless($canManage || $isOwnerDeliverable, 403, 'Only Admin/Manager can edit this resource link.');

        $data = $request->validate([
            'title' => 'required|string|max:160',
            'url' => 'required|string|max:500',
            'description' => 'nullable|string|max:1000',
            'link_type' => 'nullable|string|max:40',
            'is_completed_work' => 'nullable|boolean',
        ]);

        $safeUrl = TaskDetailService::sanitizeUrl($data['url']);
        if (!$safeUrl) {
            return back()->with('error', 'Please enter a valid http/https URL.');
        }

        $duplicate = DB::table('task_resource_links')
            ->where('task_scope', $scope)
            ->where('task_id', $link->task_id)
            ->where('url', $safeUrl)
            ->where('id', '!=', $linkId)
            ->exists();
        if ($duplicate) {
            return back()->with('error', 'Another resource link already uses this URL on this task.');
        }

        $linkType = (!empty($data['link_type']) && in_array($data['link_type'], TaskDetailService::LINK_TYPES, true))
            ? $data['link_type']
            : TaskDetailService::detectLinkType($safeUrl);

        $isCompletedWork = $canManage
            ? $request->boolean('is_completed_work', (bool) $link->is_completed_work)
            : (bool) $link->is_completed_work;

        DB::table('task_resource_links')->where('id', $linkId)->update([
            'title' => trim($data['title']),
            'url' => $safeUrl,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'link_type' => $linkType,
            'is_completed_work' => $isCompletedWork,
            'updated_at' => now(),
        ]);

        if ($scope === 'freelancer') {
            TaskDetailService::syncFreelancerDriveLinksJson((int) $link->task_id);
        }

        TaskDetailService::logActivity(
            $scope,
            (int) $link->task_id,
            $user->id,
            'Link Updated',
            "Updated link \"{$data['title']}\" ({$linkType})"
        );

        return back()->with('success', 'Resource link updated!');
    }

    public function destroyLink(int $linkId)
    {
        $user = Auth::user();
        $link = DB::table('task_resource_links')->where('id', $linkId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($link->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $link->task_id);

        $canManage = TaskDetailService::canManageTask($user, $scope);
        $isOwnerDeliverable = (bool) $link->is_completed_work && (int) $link->added_by === (int) $user->id;
        abort_unless($canManage || $isOwnerDeliverable, 403, 'Only Admin/Manager can delete this resource link.');

        DB::table('task_resource_links')->where('id', $linkId)->delete();

        if ($scope === 'freelancer') {
            TaskDetailService::syncFreelancerDriveLinksJson((int) $link->task_id);
        }

        TaskDetailService::logActivity(
            $scope,
            (int) $link->task_id,
            $user->id,
            'Link Removed',
            "Removed link \"{$link->title}\""
        );

        return back()->with('success', 'Resource link removed.');
    }

    public function storeAttachment(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, $id);

        $request->validate([
            'attachment' => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,jpg,jpeg,png,webp,gif,svg,mp4,mov',
        ]);

        $file = $request->file('attachment');
        $originalName = $file->getClientOriginalName();
        $storedPath = $file->store("task-attachments/{$scope}/{$id}", 'public');

        DB::table('task_attachments')->insert([
            'task_scope' => $scope,
            'task_id' => $id,
            'original_name' => substr($originalName, 0, 255),
            'file_path' => $storedPath,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => (int) $file->getSize(),
            'uploaded_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            'Attachment Uploaded',
            "Uploaded file \"{$originalName}\""
        );

        return back()->with('success', 'File attached successfully!');
    }

    public function downloadAttachment(int $attachmentId)
    {
        $user = Auth::user();
        $att = DB::table('task_attachments')->where('id', $attachmentId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($att->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $att->task_id);

        abort_unless(Storage::disk('public')->exists($att->file_path), 404, 'File not found on server.');

        return Storage::disk('public')->download($att->file_path, $att->original_name);
    }

    public function destroyAttachment(int $attachmentId)
    {
        $user = Auth::user();
        $att = DB::table('task_attachments')->where('id', $attachmentId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($att->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $att->task_id);

        $canManage = TaskDetailService::canManageTask($user, $scope);
        abort_unless($canManage || (int) $att->uploaded_by === (int) $user->id, 403, 'You cannot delete this attachment.');

        if (Storage::disk('public')->exists($att->file_path)) {
            Storage::disk('public')->delete($att->file_path);
        }
        DB::table('task_attachments')->where('id', $attachmentId)->delete();

        TaskDetailService::logActivity(
            $scope,
            (int) $att->task_id,
            $user->id,
            'Attachment Deleted',
            "Deleted file \"{$att->original_name}\""
        );

        return back()->with('success', 'Attachment deleted.');
    }

    public function storeSubtask(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, $id);

        $data = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        DB::table('task_subtasks')->insert([
            'task_scope' => $scope,
            'task_id' => $id,
            'title' => trim($data['title']),
            'is_completed' => false,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            'Subtask Added',
            "Added subtask \"{$data['title']}\""
        );

        return back()->with('success', 'Subtask added!');
    }

    public function toggleSubtask(int $subtaskId)
    {
        $user = Auth::user();
        $sub = DB::table('task_subtasks')->where('id', $subtaskId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($sub->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $sub->task_id);

        $newState = !$sub->is_completed;
        DB::table('task_subtasks')->where('id', $subtaskId)->update([
            'is_completed' => $newState,
            'completed_at' => $newState ? now() : null,
            'updated_at' => now(),
        ]);

        TaskDetailService::logActivity(
            $scope,
            (int) $sub->task_id,
            $user->id,
            $newState ? 'Subtask Completed' : 'Subtask Reopened',
            ($newState ? 'Completed' : 'Reopened') . " subtask \"{$sub->title}\""
        );

        return back()->with('success', $newState ? 'Subtask marked completed.' : 'Subtask reopened.');
    }

    public function destroySubtask(int $subtaskId)
    {
        $user = Auth::user();
        $sub = DB::table('task_subtasks')->where('id', $subtaskId)->firstOrFail();
        $scope = TaskDetailService::normalizeScope($sub->task_scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, (int) $sub->task_id);

        $canManage = TaskDetailService::canManageTask($user, $scope);
        abort_unless($canManage || (int) $sub->created_by === (int) $user->id, 403, 'Only Admin/Manager can delete this subtask.');

        DB::table('task_subtasks')->where('id', $subtaskId)->delete();

        TaskDetailService::logActivity(
            $scope,
            (int) $sub->task_id,
            $user->id,
            'Subtask Deleted',
            "Deleted subtask \"{$sub->title}\""
        );

        return back()->with('success', 'Subtask deleted.');
    }

    public function storeComment(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        $task = TaskDetailService::authorizeAndFindTask($user, $scope, $id);

        $data = $request->validate([
            'body' => 'required|string|max:2000',
            'comment_type' => 'nullable|in:comment,progress,completion',
        ]);
        $type = $data['comment_type'] ?? 'comment';

        if ($scope === 'employee') {
            $insert = [
                'task_id' => $id,
                'user_id' => $user->id,
                'body' => trim($data['body']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('task_comments', 'comment_type')) {
                $insert['comment_type'] = $type;
            }
            DB::table('task_comments')->insert($insert);
        } else {
            DB::table('freelancer_task_comments')->insert([
                'freelancer_task_id' => $id,
                'user_id' => $user->id,
                'body' => trim($data['body']),
                'comment_type' => $type,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $label = match ($type) {
            'progress' => 'Progress Update',
            'completion' => 'Completion Update',
            default => 'Comment Added',
        };

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            $label,
            mb_strimwidth(trim($data['body']), 0, 140, '...')
        );

        $code = $scope === 'employee' ? $task->code : $task->task_code;
        $detailUrl = $scope === 'employee' ? route('tasks.show', $id) : route('freelancers.tasks.show', $id);
        Notify::admins(
            $scope === 'employee' ? 'Task Update' : 'Freelance Task',
            "{$label} on {$code}",
            "{$user->name}: " . mb_strimwidth(trim($data['body']), 0, 100, '...'),
            $detailUrl,
            (int) $user->id
        );

        return back()->with('success', "{$label} posted!");
    }

    public function submitCompletionReport(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        $task = TaskDetailService::authorizeAndFindTask($user, $scope, $id);

        $data = $request->validate([
            'completion_report' => 'required|string|max:4000',
            'deliverable_title' => 'nullable|string|max:160',
            'deliverable_url' => 'nullable|string|max:500',
            'mark_completed' => 'nullable|boolean',
        ]);

        $now = now();
        $table = $scope === 'employee' ? 'tasks' : 'freelancer_tasks';
        $statusCol = $scope === 'employee' ? 'status' : 'work_status';
        $update = [
            'completion_report' => trim($data['completion_report']),
            'updated_at' => $now,
        ];

        $markCompleted = $request->boolean('mark_completed', false);
        if ($markCompleted) {
            $update[$statusCol] = 'Completed';
            if (empty($task->completed_at)) {
                $update['completed_at'] = $now;
            }
        }

        DB::table($table)->where('id', $id)->update($update);

        if ($scope === 'employee' && $markCompleted) {
            TaskController::syncProjectProgress((int) $task->project_id);
        }

        if (!empty($data['deliverable_url'])) {
            $safeUrl = TaskDetailService::sanitizeUrl($data['deliverable_url']);
            if ($safeUrl) {
                $exists = DB::table('task_resource_links')
                    ->where('task_scope', $scope)
                    ->where('task_id', $id)
                    ->where('url', $safeUrl)
                    ->exists();
                if (!$exists) {
                    $projectId = $scope === 'employee' ? ($task->project_id ?? null) : ($task->freelancer_project_id ?? null);
                    DB::table('task_resource_links')->insert([
                        'task_scope' => $scope,
                        'task_id' => $id,
                        'project_id' => $projectId,
                        'title' => trim((string) ($data['deliverable_title'] ?: 'Completed Work Link')),
                        'url' => $safeUrl,
                        'description' => 'Submitted with completion report',
                        'link_type' => 'Deliverable',
                        'is_completed_work' => true,
                        'added_by' => $user->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            $markCompleted ? 'Completion Report & Completed' : 'Completion Report Submitted',
            mb_strimwidth(trim($data['completion_report']), 0, 140, '...')
        );

        $code = $scope === 'employee' ? $task->code : $task->task_code;
        $detailUrl = $scope === 'employee' ? route('tasks.show', $id) : route('freelancers.tasks.show', $id);
        Notify::admins(
            $scope === 'employee' ? 'Task Report' : 'Freelance Report',
            "Report Submitted: {$code}",
            "{$user->name} submitted a completion report" . ($markCompleted ? ' and marked the task Completed.' : '.'),
            $detailUrl,
            (int) $user->id
        );

        return back()->with('success', $markCompleted ? 'Completion report submitted and task marked Completed!' : 'Completion report submitted!');
    }

    public function updateNotes(Request $request, string $scope, int $id)
    {
        $user = Auth::user();
        $scope = TaskDetailService::normalizeScope($scope);
        TaskDetailService::authorizeAndFindTask($user, $scope, $id);
        abort_unless(TaskDetailService::canManageTask($user, $scope), 403, 'Only Admin/Manager can update task instructions and notes.');

        $data = $request->validate([
            'description' => 'nullable|string|max:5000',
            'instructions' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
            'estimated_hours' => 'nullable|numeric|min:0|max:9999',
        ]);

        $table = $scope === 'employee' ? 'tasks' : 'freelancer_tasks';
        $update = [
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'instructions' => trim((string) ($data['instructions'] ?? '')) ?: null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'updated_at' => now(),
        ];
        if (array_key_exists('estimated_hours', $data) && $data['estimated_hours'] !== null && $data['estimated_hours'] !== '') {
            $update['estimated_hours'] = (float) $data['estimated_hours'];
        }

        DB::table($table)->where('id', $id)->update($update);

        TaskDetailService::logActivity(
            $scope,
            $id,
            $user->id,
            'Details Updated',
            'Updated task description, instructions, notes, or estimated hours.'
        );

        return back()->with('success', 'Task details updated!');
    }
}
