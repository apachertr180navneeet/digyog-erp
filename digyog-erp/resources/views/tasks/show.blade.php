@extends('layouts.app')
@section('title', $task->code . ' — ' . $task->title)
@section('subtitle', ($scope === 'freelancer' ? 'Freelance Task' : 'Project Task') . ' • ' . ($task->project_name ?: 'Standalone Task'))

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    @if($task->status_action_url)
      <form method="POST" action="{{ $task->status_action_url }}" class="mb-0 d-inline-flex align-items-center gap-2">
        @csrf
        <select name="{{ $task->status_field_name }}" class="form-select form-select-sm fw-600" style="min-width:140px;" onchange="this.form.submit()">
          @foreach($task->status_options as $st)
            <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
          @endforeach
        </select>
      </form>
    @endif
    <a href="{{ $task->back_url }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>{{ $task->back_label }}
    </a>
  </div>
@endsection

@section('content')
  @php
    $stTone = match($task->status) {
      'Completed' => 'success',
      'Overdue' => 'danger',
      'In Progress' => 'primary',
      'In Review' => 'warning',
      'Testing' => 'info',
      default => 'secondary',
    };
    $prTone = match($task->priority) {
      'Critical' => 'danger',
      'High' => 'warning',
      'Medium' => 'info',
      default => 'secondary',
    };
    $linkify = function (?string $text): string {
      if (!$text || trim($text) === '') {
        return '';
      }
      return nl2br(preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary text-break fw-500">$1</a>', e($text)));
    };
    $startLabel = !empty($task->start_date)
      ? \Carbon\Carbon::parse($task->start_date)->format('d M Y')
      : (!empty($task->created_at) ? \Carbon\Carbon::parse($task->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') : '—');
    $dueLabel = !empty($task->due_date) ? \Carbon\Carbon::parse($task->due_date)->format('d M Y') : 'Not set';
    $completedLabel = ($task->status === 'Completed' && ($task->completed_at ?? $task->updated_at ?? null))
      ? \Carbon\Carbon::parse($task->completed_at ?? $task->updated_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M Y, h:i A')
      : null;

    $totalSubtasks = $subtasks->count() + $childTasks->count();
    $doneSubtasks = $subtasks->where('is_completed', true)->count() + $childTasks->where('status', 'Completed')->count();
    $subtaskPct = $totalSubtasks > 0 ? (int) round(($doneSubtasks / $totalSubtasks) * 100) : 0;
  @endphp

  <!-- 1. TASK OVERVIEW -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="kpi-icon primary" style="width:32px;height:32px;font-size:14px;"><i class="bi bi-card-checklist"></i></span>
        <h6 class="fw-bold mb-0">1. Task Overview</h6>
        <span class="code-pill">{{ $task->code }}</span>
        @if(!empty($task->category_name))
          <span class="badge rounded-pill" style="background:{{ $task->category_color }};color:#fff;font-size:11px;padding:3px 9px;">{{ $task->category_name }}</span>
        @endif
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge-soft badge-soft-{{ $prTone }}"><i class="bi bi-flag-fill me-1"></i>{{ $task->priority }}</span>
        <span class="badge-soft badge-soft-{{ $stTone }}">{{ $task->status }}</span>
        @if($task->carry_forward_count > 0)
          <span class="badge-soft badge-soft-warning">CF: {{ $task->carry_forward_count }}x</span>
        @endif
      </div>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-xl-3 col-md-4 col-6">
          <div class="p-3 rounded border bg-light h-100">
            <div class="fs-11 text-muted text-uppercase fw-600">Project</div>
            <div class="fw-600 fs-13 mt-1">{{ $task->project_name ?: 'Standalone Task' }}</div>
            @if($task->project_code)<div class="fs-11 text-muted">{{ $task->project_code }}</div>@endif
          </div>
        </div>
        <div class="col-xl-3 col-md-4 col-6">
          <div class="p-3 rounded border bg-light h-100">
            <div class="fs-11 text-muted text-uppercase fw-600">Assigned To</div>
            <div class="fw-600 fs-13 mt-1">{{ $task->assignee_name }}</div>
            @if($task->assignee_code)<div class="fs-11 text-muted">{{ $task->assignee_code }}</div>@endif
          </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
          <div class="p-3 rounded border bg-light h-100">
            <div class="fs-11 text-muted text-uppercase fw-600">Start / Assigned</div>
            <div class="fw-600 fs-13 tabular-nums mt-1">{{ $startLabel }}</div>
          </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
          <div class="p-3 rounded border bg-light h-100">
            <div class="fs-11 text-muted text-uppercase fw-600">Deadline</div>
            <div class="fw-600 fs-13 tabular-nums mt-1">{{ $dueLabel }}</div>
          </div>
        </div>
        <div class="col-xl-2 col-md-4 col-6">
          <div class="p-3 rounded border bg-light h-100">
            <div class="fs-11 text-muted text-uppercase fw-600">Estimated Hours</div>
            <div class="fw-600 fs-13 tabular-nums mt-1">{{ number_format($task->estimated_hours, 2) }} hrs</div>
            @if($scope === 'employee' && $task->actual_hours > 0)
              <div class="fs-11 text-muted">Actual: {{ number_format($task->actual_hours, 2) }} hrs</div>
            @endif
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-3 mt-3 pt-3 border-top fs-12 text-muted">
        <span><i class="bi bi-person-check me-1"></i>Created / Assigned by: <strong class="text-body">{{ $task->created_by_name }}</strong></span>
        @if($completedLabel)
          <span class="text-success fw-600"><i class="bi bi-check-circle-fill me-1"></i>Completed: {{ $completedLabel }}</span>
        @endif
        @if($scope === 'freelancer')
          <span><i class="bi bi-hash me-1"></i>Qty: <strong class="text-body">{{ $task->qty }}</strong></span>
          <span><i class="bi bi-currency-rupee me-1"></i>Agreed: <strong class="text-body">₹{{ number_format($task->agreed_amount, 0) }}</strong></span>
          <span>Paid: <strong class="text-success">₹{{ number_format($task->paid_amount, 0) }}</strong></span>
          <span class="badge-soft badge-soft-{{ $task->payment_status === 'Paid' ? 'success' : ($task->payment_status === 'Partial' ? 'warning' : 'danger') }}">{{ $task->payment_status }}</span>
        @endif
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Main Left Column -->
    <div class="col-lg-8 d-flex flex-column gap-4">

      <!-- 2. TASK DESCRIPTION -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold mb-0"><i class="bi bi-file-text text-primary me-2"></i>2. Task Description</h6>
          @if($canManage)
            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12" data-bs-toggle="modal" data-bs-target="#editTaskDetailsModal">
              <i class="bi bi-pencil me-1"></i>Edit Details
            </button>
          @endif
        </div>
        <div class="card-body fs-13">
          @if(!empty($task->description))
            <div style="line-height:1.65;">{!! $linkify($task->description) !!}</div>
          @else
            <div class="text-muted">No description provided for this task yet.</div>
          @endif
        </div>
      </div>

      <!-- 3. INSTRUCTIONS & NOTES -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold mb-0"><i class="bi bi-journal-text text-info me-2"></i>3. Instructions &amp; Notes</h6>
          @if($canManage)
            <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 fs-12" data-bs-toggle="modal" data-bs-target="#editTaskDetailsModal">
              <i class="bi bi-pencil me-1"></i>Update
            </button>
          @endif
        </div>
        <div class="card-body d-flex flex-column gap-3 fs-13">
          <div>
            <div class="fs-11 text-uppercase fw-700 text-muted mb-1">Task Instructions</div>
            @if(!empty($task->instructions))
              <div class="p-3 rounded bg-light border" style="line-height:1.6;">{!! $linkify($task->instructions) !!}</div>
            @else
              <div class="text-muted">No specific instructions added.</div>
            @endif
          </div>
          <div>
            <div class="fs-11 text-uppercase fw-700 text-muted mb-1">Additional Notes</div>
            @if(!empty($task->notes))
              <div class="p-3 rounded bg-light border" style="line-height:1.6;">{!! $linkify($task->notes) !!}</div>
            @else
              <div class="text-muted">No additional notes.</div>
            @endif
          </div>
          @if(!empty($task->manager_feedback))
            <div>
              <div class="fs-11 text-uppercase fw-700 text-warning mb-1">Manager Feedback</div>
              <div class="p-3 rounded border" style="background:rgba(245,158,11,0.08);line-height:1.6;">{!! $linkify($task->manager_feedback) !!}</div>
            </div>
          @endif
          @if(!empty($task->completion_report))
            <div>
              <div class="fs-11 text-uppercase fw-700 text-success mb-1"><i class="bi bi-check2-circle me-1"></i>Submitted Completion Report</div>
              <div class="p-3 rounded border" style="background:rgba(22,163,74,0.08);line-height:1.6;">{!! $linkify($task->completion_report) !!}</div>
            </div>
          @endif
        </div>
      </div>

      <!-- 4. REFERENCE LINKS & RESOURCES -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h6 class="fw-bold mb-0"><i class="bi bi-link-45deg text-primary me-2"></i>4. Reference Links &amp; Resources</h6>
          <button type="button" class="btn btn-sm btn-primary py-1 px-2 fs-12" data-bs-toggle="modal" data-bs-target="#addResourceLinkModal">
            <i class="bi bi-plus-lg me-1"></i>{{ $canManage ? 'Add Resource Link' : 'Add Completed Work Link' }}
          </button>
        </div>
        <div class="card-body d-flex flex-column gap-3">
          @if($projectResources->isNotEmpty())
            <div>
              <div class="fs-11 text-uppercase fw-700 text-muted mb-2">Project Resources (Inherited)</div>
              <div class="d-flex flex-column gap-2">
                @foreach($projectResources as $pr)
                  @php $meta = \App\Services\TaskDetailService::linkTypeMeta($pr->link_type); @endphp
                  <div class="border rounded p-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                    <div class="d-flex align-items-center gap-2" style="min-width:0;">
                      <span class="badge-soft badge-soft-{{ $meta['tone'] }}"><i class="bi {{ $meta['icon'] }} me-1"></i>{{ $pr->link_type }}</span>
                      <div class="text-truncate">
                        <div class="fw-600 fs-13">{{ $pr->title }}</div>
                        <div class="fs-11 text-muted text-truncate" style="max-width:420px;">{{ $pr->url }}</div>
                      </div>
                    </div>
                    <a href="{{ $pr->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Open
                    </a>
                  </div>
                @endforeach
              </div>
            </div>
          @endif

          <div>
            <div class="fs-11 text-uppercase fw-700 text-muted mb-2">Task Links ({{ $resourceLinks->count() }})</div>
            @if($resourceLinks->isNotEmpty())
              <div class="d-flex flex-column gap-2">
                @foreach($resourceLinks as $lnk)
                  @php $meta = \App\Services\TaskDetailService::linkTypeMeta($lnk->link_type ?? 'Reference'); @endphp
                  <div class="border rounded p-3 d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div style="min-width:0;flex:1;">
                      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge-soft badge-soft-{{ $meta['tone'] }} fs-11"><i class="bi {{ $meta['icon'] }} me-1"></i>{{ $lnk->link_type }}</span>
                        <span class="fw-600 fs-13">{{ $lnk->title }}</span>
                      </div>
                      <a href="{{ $lnk->url }}" target="_blank" rel="noopener noreferrer" class="fs-12 text-primary text-break d-inline-block">
                        {{ $lnk->url }} <i class="bi bi-box-arrow-up-right ms-1 fs-10"></i>
                      </a>
                      @if(!empty($lnk->description))
                        <div class="fs-12 text-muted mt-1">{{ $lnk->description }}</div>
                      @endif
                      <div class="fs-11 text-muted mt-1">
                        Added by {{ $lnk->added_by_name ?: 'Admin' }}
                        @if(!empty($lnk->created_at)) • {{ \Carbon\Carbon::parse($lnk->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} @endif
                      </div>
                    </div>
                    <div class="d-inline-flex gap-1 flex-shrink-0">
                      <a href="{{ $lnk->url }}" target="_blank" rel="noopener noreferrer" class="tbl-action-btn view" title="Open in new tab"><i class="bi bi-box-arrow-up-right"></i></a>
                      @if($canManage && !empty($lnk->id))
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editLinkModal{{ $lnk->id }}" title="Edit Link"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('task-details.links.destroy', $lnk->id) }}" data-confirm="Remove link {{ $lnk->title }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Delete Link"><i class="bi bi-trash"></i></button>
                        </form>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            @else
              <div class="text-muted fs-13">No task resource links added yet.</div>
            @endif
          </div>

          @if($completedWorkLinks->isNotEmpty())
            <div class="pt-2 border-top">
              <div class="fs-11 text-uppercase fw-700 text-success mb-2"><i class="bi bi-check2-circle me-1"></i>Submitted Deliverable / Completed Work Links ({{ $completedWorkLinks->count() }})</div>
              <div class="d-flex flex-column gap-2">
                @foreach($completedWorkLinks as $lnk)
                  <div class="border rounded p-3 d-flex flex-wrap justify-content-between align-items-start gap-2" style="background:rgba(22,163,74,0.04);">
                    <div style="min-width:0;flex:1;">
                      <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <span class="badge-soft badge-soft-success fs-11"><i class="bi bi-check2-circle me-1"></i>{{ $lnk->link_type }}</span>
                        <span class="fw-600 fs-13">{{ $lnk->title }}</span>
                      </div>
                      <a href="{{ $lnk->url }}" target="_blank" rel="noopener noreferrer" class="fs-12 text-success text-break d-inline-block fw-500">
                        {{ $lnk->url }} <i class="bi bi-box-arrow-up-right ms-1 fs-10"></i>
                      </a>
                      @if(!empty($lnk->description))
                        <div class="fs-12 text-muted mt-1">{{ $lnk->description }}</div>
                      @endif
                      <div class="fs-11 text-muted mt-1">Submitted by {{ $lnk->added_by_name ?: 'User' }}</div>
                    </div>
                    <div class="d-inline-flex gap-1 flex-shrink-0">
                      <a href="{{ $lnk->url }}" target="_blank" rel="noopener noreferrer" class="tbl-action-btn view" title="Open in new tab"><i class="bi bi-box-arrow-up-right"></i></a>
                      @if(($canManage || (int) $lnk->added_by === (int) auth()->id()) && !empty($lnk->id))
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editLinkModal{{ $lnk->id }}" title="Edit Link"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('task-details.links.destroy', $lnk->id) }}" data-confirm="Remove deliverable link {{ $lnk->title }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Delete Link"><i class="bi bi-trash"></i></button>
                        </form>
                      @endif
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- 5. ATTACHMENTS & DOCUMENTS -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h6 class="fw-bold mb-0"><i class="bi bi-paperclip text-info me-2"></i>5. Attachments &amp; Documents ({{ $attachments->count() }})</h6>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('task-details.attachments.store', [$scope, $task->id]) }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-center gap-2 mb-3">
            @csrf
            <input type="file" name="attachment" class="form-control form-control-sm" style="max-width:340px;" required>
            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-upload me-1"></i>Upload File</button>
            <span class="fs-11 text-muted">Max 10 MB • PDF, Office, Images, ZIP, Video</span>
          </form>

          @if($attachments->isNotEmpty())
            <div class="list-group list-group-flush border rounded">
              @foreach($attachments as $att)
                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="d-flex align-items-center gap-2" style="min-width:0;">
                    <i class="bi bi-file-earmark-arrow-down text-primary fs-5"></i>
                    <div class="text-truncate">
                      <div class="fw-600 fs-13 text-truncate">{{ $att->original_name }}</div>
                      <div class="fs-11 text-muted">
                        {{ \App\Services\TaskDetailService::formatFileSize((int) $att->file_size) }}
                        • Uploaded by {{ $att->uploaded_by_name ?: 'User' }}
                        @if(!empty($att->created_at)) • {{ \Carbon\Carbon::parse($att->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} @endif
                      </div>
                    </div>
                  </div>
                  <div class="d-inline-flex gap-1">
                    <a href="{{ route('task-details.attachments.download', $att->id) }}" class="btn btn-sm btn-outline-success py-1 px-2 fs-12">
                      <i class="bi bi-download me-1"></i>Download
                    </a>
                    @if($canManage || (int) $att->uploaded_by === (int) auth()->id())
                      <form method="POST" action="{{ route('task-details.attachments.destroy', $att->id) }}" data-confirm="Delete attachment {{ $att->original_name }}?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Delete Attachment"><i class="bi bi-trash"></i></button>
                      </form>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <div class="text-muted fs-13">No files attached to this task yet.</div>
          @endif
        </div>
      </div>

      <!-- 6. SUBTASKS -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h6 class="fw-bold mb-0"><i class="bi bi-list-check text-success me-2"></i>6. Subtasks ({{ $doneSubtasks }}/{{ $totalSubtasks }})</h6>
          @if($totalSubtasks > 0)
            <span class="badge-soft badge-soft-{{ $subtaskPct === 100 ? 'success' : 'primary' }}">{{ $subtaskPct }}% Complete</span>
          @endif
        </div>
        <div class="card-body">
          @if($totalSubtasks > 0)
            <div class="progress mb-3" style="height:6px;">
              <div class="progress-bar {{ $subtaskPct === 100 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $subtaskPct }}%"></div>
            </div>
          @endif

          <form method="POST" action="{{ route('task-details.subtasks.store', [$scope, $task->id]) }}" class="d-flex gap-2 mb-3">
            @csrf
            <input type="text" name="title" class="form-control form-control-sm" placeholder="Add a checklist subtask..." required>
            <button type="submit" class="btn btn-sm btn-primary flex-shrink-0"><i class="bi bi-plus-lg me-1"></i>Add</button>
          </form>

          @if($subtasks->isNotEmpty())
            <div class="list-group list-group-flush border rounded mb-3">
              @foreach($subtasks as $sub)
                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                  <form method="POST" action="{{ route('task-details.subtasks.toggle', $sub->id) }}" class="mb-0 d-flex align-items-center gap-2 flex-grow-1">
                    @csrf
                    <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent fs-5 {{ $sub->is_completed ? 'text-success' : 'text-muted' }}" title="Toggle subtask">
                      <i class="bi {{ $sub->is_completed ? 'bi-check-square-fill' : 'bi-square' }}"></i>
                    </button>
                    <span class="fs-13 {{ $sub->is_completed ? 'text-decoration-line-through text-muted' : 'fw-500' }}">{{ $sub->title }}</span>
                  </form>
                  @if($canManage || (int) $sub->created_by === (int) auth()->id())
                    <form method="POST" action="{{ route('task-details.subtasks.destroy', $sub->id) }}" class="mb-0">
                      @csrf @method('DELETE')
                      <button type="submit" class="tbl-action-btn delete" title="Delete Subtask"><i class="bi bi-trash"></i></button>
                    </form>
                  @endif
                </div>
              @endforeach
            </div>
          @endif

          @if($childTasks->isNotEmpty())
            <div class="fs-11 text-uppercase fw-700 text-muted mb-2">Linked Child Tasks</div>
            <div class="table-responsive border rounded">
              <table class="table table-erp mb-0">
                <thead><tr><th>Code</th><th>Title</th><th>Assignee</th><th>Status</th></tr></thead>
                <tbody>
                  @foreach($childTasks as $ct)
                    <tr>
                      <td><a href="{{ route('tasks.show', $ct->id) }}" class="code-pill text-decoration-none">{{ $ct->code }}</a></td>
                      <td class="fw-600 fs-13"><a href="{{ route('tasks.show', $ct->id) }}" class="text-body text-decoration-none">{{ $ct->title }}</a></td>
                      <td class="fs-12">{{ $ct->assignee_name ?: 'Unassigned' }}</td>
                      <td><span class="badge-soft badge-soft-{{ $ct->status === 'Completed' ? 'success' : 'primary' }}">{{ $ct->status }}</span></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif

          @if($subtasks->isEmpty() && $childTasks->isEmpty())
            <div class="text-muted fs-13">No subtasks added yet.</div>
          @endif
        </div>
      </div>

      <!-- 7. COMMENTS & ACTIVITY HISTORY -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-chat-left-text text-primary me-2"></i>7. Comments &amp; Activity History</h6>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('task-details.comments.store', [$scope, $task->id]) }}" class="mb-4">
            @csrf
            <div class="d-flex flex-wrap gap-2 mb-2">
              <select name="comment_type" class="form-select form-select-sm" style="width:auto;">
                <option value="comment">Comment</option>
                <option value="progress">Progress Update</option>
                <option value="completion">Completion Note</option>
              </select>
            </div>
            <textarea name="body" class="form-control mb-2" rows="2" placeholder="Post a comment, question, or progress update..." required></textarea>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-send me-1"></i>Post Update</button>
          </form>

          <div class="mb-4">
            <div class="fs-11 text-uppercase fw-700 text-muted mb-2">Comments &amp; Updates ({{ $comments->count() }})</div>
            @forelse($comments as $c)
              @php
                $cType = $c->comment_type ?? 'comment';
                $cTone = match($cType) { 'progress' => 'info', 'completion' => 'success', default => 'secondary' };
                $cLabel = match($cType) { 'progress' => 'Progress Update', 'completion' => 'Completion Note', default => 'Comment' };
              @endphp
              <div class="border rounded p-3 mb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                  <div class="d-flex align-items-center gap-2">
                    <strong class="fs-13">{{ $c->user_name }}</strong>
                    @if(!empty($c->role_name))<span class="badge-soft badge-soft-primary fs-10">{{ $c->role_name }}</span>@endif
                    <span class="badge-soft badge-soft-{{ $cTone }} fs-10">{{ $cLabel }}</span>
                  </div>
                  <span class="fs-11 text-muted tabular-nums">{{ \Carbon\Carbon::parse($c->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</span>
                </div>
                <div class="fs-13" style="line-height:1.55;">{!! $linkify($c->body) !!}</div>
              </div>
            @empty
              <div class="text-muted fs-13">No comments posted yet.</div>
            @endforelse
          </div>

          <div class="pt-3 border-top">
            <div class="fs-11 text-uppercase fw-700 text-muted mb-2">Activity History ({{ $activities->count() }})</div>
            @forelse($activities as $act)
              <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-bottom fs-12">
                <div>
                  <span class="badge-soft badge-soft-secondary me-1 fs-10">{{ $act->action }}</span>
                  <span>{{ $act->description }}</span>
                  <span class="text-muted ms-1">— {{ $act->user_name ?: 'System' }}</span>
                </div>
                <span class="fs-11 text-muted tabular-nums flex-shrink-0">{{ \Carbon\Carbon::parse($act->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
              </div>
            @empty
              <div class="text-muted fs-12">No activity logged yet.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>

    <!-- Right Sidebar Column -->
    <div class="col-lg-4 d-flex flex-column gap-4">
      <!-- Submit Work Update / Completion Report -->
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h6 class="fw-bold mb-0"><i class="bi bi-check2-circle text-success me-2"></i>Submit Work / Completion Report</h6>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('task-details.completion-report', [$scope, $task->id]) }}" class="d-flex flex-column gap-3">
            @csrf
            <div>
              <label class="form-label required fs-12">Work Summary / Report</label>
              <textarea name="completion_report" class="form-control form-control-sm" rows="4" placeholder="Summarize what was completed, deliverables, or blockers..." required>{{ old('completion_report', $task->completion_report) }}</textarea>
            </div>
            <div>
              <label class="form-label fs-12">Completed Work Link Title</label>
              <input type="text" name="deliverable_title" class="form-control form-control-sm" placeholder="e.g. Final Design Drive / PR Link">
            </div>
            <div>
              <label class="form-label fs-12">Completed Work URL</label>
              <input type="url" name="deliverable_url" class="form-control form-control-sm" placeholder="https://...">
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="mark_completed" value="1" id="markTaskCompletedCb" @checked($task->status !== 'Completed')>
              <label class="form-check-label fs-12 fw-600" for="markTaskCompletedCb">Mark task as Completed</label>
            </div>
            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-send-check me-1"></i>Submit Report</button>
          </form>
        </div>
      </div>

      @if($scope === 'employee' && $carryForwards->isNotEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-arrow-repeat text-warning me-2"></i>Carry-Forward History</h6>
          </div>
          <div class="card-body p-0">
            <div class="list-group list-group-flush">
              @foreach($carryForwards as $cf)
                <div class="list-group-item fs-12">
                  <div class="fw-600 tabular-nums">
                    {{ $cf->previous_due_date ? \Carbon\Carbon::parse($cf->previous_due_date)->format('d-m-Y') : '—' }}
                    → {{ \Carbon\Carbon::parse($cf->revised_due_date)->format('d-m-Y') }}
                  </div>
                  @if($cf->reason)<div class="text-muted mt-1">{{ $cf->reason }}</div>@endif
                  <div class="fs-11 text-muted mt-1">By {{ $cf->approved_by_name ?: 'Manager' }}</div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif

      @if($scope === 'employee' && $timeLogs->isNotEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-stopwatch text-info me-2"></i>Recent Time Logs</h6>
          </div>
          <div class="card-body p-0">
            <div class="list-group list-group-flush">
              @foreach($timeLogs as $tl)
                <div class="list-group-item d-flex justify-content-between align-items-center fs-12">
                  <div>
                    <div class="fw-600">{{ $tl->employee_name }}</div>
                    <div class="fs-11 text-muted">{{ \Carbon\Carbon::parse($tl->work_date)->format('d-m-Y') }}</div>
                  </div>
                  <span class="badge-soft badge-soft-info tabular-nums">{{ intdiv((int) $tl->duration_minutes, 60) }}h {{ (int) $tl->duration_minutes % 60 }}m</span>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif

      @if($scope === 'employee' && $dailyReports->isNotEmpty())
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-transparent py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-clipboard-check text-primary me-2"></i>Linked Daily Reports</h6>
          </div>
          <div class="card-body p-0">
            <div class="list-group list-group-flush">
              @foreach($dailyReports as $dr)
                <div class="list-group-item fs-12">
                  <div class="d-flex justify-content-between fw-600">
                    <span>{{ $dr->employee_name }}</span>
                    <span class="text-muted tabular-nums">{{ \Carbon\Carbon::parse($dr->report_date)->format('d-m-Y') }}</span>
                  </div>
                  <div class="text-muted mt-1">{{ \Illuminate\Support\Str::limit($dr->work_completed, 120) }}</div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Add Resource / Deliverable Link Modal -->
  <div class="modal fade" id="addResourceLinkModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('task-details.links.store', [$scope, $task->id]) }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-link-45deg text-primary me-1"></i>{{ $canManage ? 'Add Task Resource Link' : 'Add Completed Work Link' }}</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body d-flex flex-column gap-3">
            <div>
              <label class="form-label required">Link Title</label>
              <input type="text" name="title" class="form-control" placeholder="e.g. Google Drive Assets, GitHub PR, Reference Doc" required>
            </div>
            <div>
              <label class="form-label required">URL</label>
              <input type="url" name="url" class="form-control" placeholder="https://..." required>
            </div>
            <div>
              <label class="form-label">Link Type</label>
              <select name="link_type" class="form-select">
                @foreach($linkTypes as $lt)
                  <option value="{{ $lt }}" @selected(!$canManage && $lt === 'Deliverable')>{{ $lt }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label">Description (Optional)</label>
              <textarea name="description" class="form-control" rows="2" placeholder="What is inside this link?"></textarea>
            </div>
            @if($canManage)
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_completed_work" value="1" id="addLinkCompletedCb">
                <label class="form-check-label fs-12" for="addLinkCompletedCb">Mark as completed deliverable link</label>
              </div>
            @endif
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Link</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Resource Link Modals -->
  @foreach($resourceLinks->concat($completedWorkLinks) as $lnk)
    @if(!empty($lnk->id) && ($canManage || (int) $lnk->added_by === (int) auth()->id()))
      <div class="modal fade" id="editLinkModal{{ $lnk->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form method="POST" action="{{ route('task-details.links.update', $lnk->id) }}">
              @csrf @method('PUT')
              <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Resource Link</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body d-flex flex-column gap-3">
                <div>
                  <label class="form-label required">Link Title</label>
                  <input type="text" name="title" class="form-control" value="{{ $lnk->title }}" required>
                </div>
                <div>
                  <label class="form-label required">URL</label>
                  <input type="url" name="url" class="form-control" value="{{ $lnk->url }}" required>
                </div>
                <div>
                  <label class="form-label">Link Type</label>
                  <select name="link_type" class="form-select">
                    @foreach($linkTypes as $lt)
                      <option value="{{ $lt }}" @selected($lnk->link_type === $lt)>{{ $lt }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label class="form-label">Description</label>
                  <textarea name="description" class="form-control" rows="2">{{ $lnk->description }}</textarea>
                </div>
                @if($canManage)
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_completed_work" value="1" id="editLinkComp{{ $lnk->id }}" @checked($lnk->is_completed_work)>
                    <label class="form-check-label fs-12" for="editLinkComp{{ $lnk->id }}">Completed deliverable link</label>
                  </div>
                @endif
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Update Link</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach

  <!-- Admin / Manager Edit Task Details Modal -->
  @if($canManage)
    <div class="modal fade" id="editTaskDetailsModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form method="POST" action="{{ route('task-details.notes.update', [$scope, $task->id]) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Description, Instructions &amp; Notes</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-12">
                <label class="form-label">Task Description</label>
                <textarea name="description" class="form-control" rows="3">{{ $task->description }}</textarea>
              </div>
              <div class="col-12">
                <label class="form-label">Instructions</label>
                <textarea name="instructions" class="form-control" rows="3" placeholder="Step-by-step requirements and expectations...">{{ $task->instructions }}</textarea>
              </div>
              <div class="col-md-8">
                <label class="form-label">Additional Notes</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Important notes, credentials hint, constraints...">{{ $task->notes }}</textarea>
              </div>
              <div class="col-md-4">
                <label class="form-label">Estimated Hours</label>
                <input type="number" step="0.25" min="0" name="estimated_hours" class="form-control" value="{{ $task->estimated_hours }}">
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
