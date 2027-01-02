@extends('layouts.app')
@section('title', 'Tasks & Subtasks')
@section('subtitle', 'Track tasks, automatic deadline status, and carry-forward (original Task ID never duplicated).')

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('tasks.daily') }}" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-calendar2-check me-1"></i>Daily Work
    </a>
    @if(auth()->user()->hasPermission('tasks.manage') || auth()->user()->hasPermission('tasks.view'))
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal">
        <i class="bi bi-plus-lg me-1"></i>Create Task
      </button>
    @endif
  </div>
@endsection

@section('content')
  <!-- KPI Summary Strip -->
  <div class="row g-3 mb-4" id="taskKpiFilterStrip">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card task-kpi-filter active" data-filter-status="all" style="cursor:pointer;box-shadow:0 0 0 2px #2563EB;">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Tasks</div><div class="kpi-value" id="taskKpiTotal">{{ $stats['total'] }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-check2-square"></i></div>
        </div>
        <div class="kpi-meta">Visible in your scope</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card task-kpi-filter" data-filter-status="In Progress" style="cursor:pointer;">
        <div class="kpi-top">
          <div><div class="kpi-label">In Progress</div><div class="kpi-value" id="taskKpiInProgress">{{ $stats['in_progress'] }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-play-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">Active work items</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card task-kpi-filter" data-filter-status="Overdue" style="cursor:pointer;">
        <div class="kpi-top">
          <div><div class="kpi-label">Overdue</div><div class="kpi-value" id="taskKpiOverdue">{{ $stats['overdue'] }}</div></div>
          <div class="kpi-icon danger"><i class="bi bi-exclamation-octagon-fill"></i></div>
        </div>
        <div class="kpi-meta">Past deadline</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card task-kpi-filter" data-filter-status="Completed" style="cursor:pointer;">
        <div class="kpi-top">
          <div><div class="kpi-label">Completed</div><div class="kpi-value" id="taskKpiCompleted">{{ $stats['completed'] }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">Finished tasks</div>
      </div>
    </div>
  </div>

  <!-- Filter Toolbar -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="p-3">
      <form method="GET" action="{{ route('tasks.index') }}" class="d-flex flex-wrap align-items-center gap-2 w-100">
        <div class="input-group input-group-sm" style="max-width:250px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search task code, title...">
        </div>
        @if(!($isEmployee ?? false))
          <select name="assignee_id" id="taskAssigneeFilter" class="form-select form-select-sm" style="width:auto;min-width:175px;padding-right:2rem;" aria-label="Filter by Employee">
            <option value="">All Employees</option>
            @foreach($employees as $emp)
              <option value="{{ $emp->id }}" @selected((int) ($selectedAssigneeId ?? 0) === (int) $emp->id)>
                {{ trim($emp->first_name . ' ' . ($emp->last_name ?? '')) }} ({{ $emp->employee_code }})
              </option>
            @endforeach
          </select>
        @endif
        <select name="project_id" class="form-select form-select-sm" style="width:auto;min-width:155px;padding-right:2rem;">
          <option value="">All Projects</option>
          @foreach($projects as $p)
            <option value="{{ $p->id }}" @selected(request('project_id') == $p->id)>{{ $p->code }} — {{ $p->name }}</option>
          @endforeach
        </select>
        <select name="category_id" id="taskCategoryFilter" class="form-select form-select-sm" style="width:auto;min-width:145px;padding-right:2rem;" aria-label="Filter by Category">
          <option value="">All Categories</option>
          @foreach($categories as $cat)
            <option value="{{ $cat->id }}" @selected((int) ($selectedCategoryId ?? 0) === (int) $cat->id)>{{ $cat->name }}</option>
          @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width:auto;min-width:135px;padding-right:2rem;">
          <option value="">All Status</option>
          @foreach(['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed', 'Overdue', 'On Hold'] as $st)
            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
          @endforeach
        </select>
        <select name="priority" class="form-select form-select-sm" style="width:auto;min-width:120px;padding-right:2rem;">
          <option value="">All Priority</option>
          @foreach(['Low', 'Medium', 'High', 'Critical'] as $pr)
            <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ $pr }}</option>
          @endforeach
        </select>
        @php
          $taskDateField = in_array(request('date_field'), ['assigned', 'completed', 'due'], true) ? request('date_field') : 'assigned';
          $taskDateFrom = (string) request('date_from', '');
          $taskDateTo = (string) request('date_to', '');
        @endphp
        <div class="input-group input-group-sm" style="width:auto;">
          <span class="input-group-text bg-transparent" title="Date Filter Type"><i class="bi bi-calendar3 text-primary"></i></span>
          <select name="date_field" id="taskDateField" class="form-select form-select-sm" style="width:auto;min-width:118px;padding-right:1.75rem;" aria-label="Filter Date Type">
            <option value="assigned" @selected($taskDateField === 'assigned')>Assigned</option>
            <option value="completed" @selected($taskDateField === 'completed')>Completed</option>
            <option value="due" @selected($taskDateField === 'due')>Due Date</option>
          </select>
          <input type="date" name="date_from" id="taskDateFrom" value="{{ $taskDateFrom }}" class="form-control form-control-sm" style="width:136px;" title="From Date" aria-label="From Date">
          <input type="date" name="date_to" id="taskDateTo" value="{{ $taskDateTo }}" class="form-control form-control-sm" style="width:136px;" title="To Date" aria-label="To Date">
        </div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request('q') || request('project_id') || request('status') || request('priority') || ($selectedAssigneeId ?? null) || ($selectedCategoryId ?? null) || $taskDateFrom !== '' || $taskDateTo !== '')
          <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @else
          <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary d-none" id="taskLiveResetBtn">Reset</a>
        @endif
        <span class="ms-lg-auto badge-soft badge-soft-primary" id="tasksTotalBadge">
          {{ $tasks->count() }} Task(s)
        </span>
      </form>
    </div>
  </div>

  <!-- Unified Tasks Table -->
  @if($tasks->isNotEmpty())
    @php
      $scopedInitialTasks = $tasks
        ->when($selectedAssigneeId ?? null, fn ($c, $aid) => $c->where('assignee_id', $aid))
        ->when($selectedCategoryId ?? null, fn ($c, $cid) => $c->where('category_id', $cid));
      $activeTasksCount = $scopedInitialTasks->where('status', '!=', 'Completed')->count();
      $completedTasksCount = $scopedInitialTasks->where('status', 'Completed')->count();
      $defaultTaskTab = request('status') === 'Completed' ? 'completed' : (request('status') ? 'all' : 'active');
    @endphp
    <div id="tasksTabSection">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="nav task-seg-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:4px;border-radius:10px;display:inline-flex;flex-wrap:wrap;gap:4px;">
          <button type="button" class="nav-link btn btn-sm border-0 task-status-tab {{ $defaultTaskTab === 'active' ? 'active' : '' }}" data-filter="active" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Active <span class="badge rounded-pill bg-white text-primary ms-1 task-tab-count" data-count-for="active">{{ $activeTasksCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 task-status-tab {{ $defaultTaskTab === 'completed' ? 'active' : '' }}" data-filter="completed" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 task-tab-count" data-count-for="completed">{{ $completedTasksCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 task-status-tab {{ $defaultTaskTab === 'all' ? 'active' : '' }}" data-filter="all" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 task-tab-count" data-count-for="all">{{ $scopedInitialTasks->count() }}</span>
          </button>
        </div>
      </div>
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table table-erp mb-0">
          <thead>
            <tr>
              <th style="width:46px;" class="text-center">#</th>
              <th>Code</th>
              <th>Project</th>
              <th>Task &amp; Category</th>
              <th>Assignee</th>
              <th>Priority</th>
              <th>Timeline</th>
              <th>CF</th>
              <th>Status</th>
              <th class="text-end" style="width:140px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($tasks as $t)
              @php
                $tone = match($t->status) {
                  'Completed' => 'success',
                  'Overdue' => 'danger',
                  'In Progress' => 'primary',
                  'In Review' => 'warning',
                  'Testing' => 'info',
                  default => 'secondary',
                };
                $prTone = match($t->priority) {
                  'Critical' => 'danger',
                  'High' => 'warning',
                  'Medium' => 'info',
                  default => 'secondary',
                };
                $catNormal = isset($t->category_normal_mins) ? (int) $t->category_normal_mins : 0;
                $catDelay = isset($t->category_delay_mins) ? (int) $t->category_delay_mins : 0;
                $actualMins = (int) round(((float) ($t->actual_hours ?? 0)) * 60);
                $runningIso = $runningTimers->get($t->id);
                $liveElapsedMins = $runningIso ? (int) \Carbon\Carbon::parse($runningIso, 'UTC')->diffInMinutes(\Carbon\Carbon::now('UTC')) : 0;
                $totalTrackedMins = $actualMins + $liveElapsedMins;
                $rowBg = '';
                $rowBorder = '';
                $delayBadge = null;
                if ($catNormal > 0 && ($totalTrackedMins > 0 || $runningIso)) {
                  if ($catDelay > 0 && $totalTrackedMins > $catDelay) {
                    $rowBg = 'background:rgba(220,38,38,0.16);';
                    $rowBorder = 'box-shadow:inset 4px 0 0 #DC2626;';
                    $delayBadge = ['text' => 'Delay Work', 'style' => 'background:#DC2626;color:#FFFFFF;'];
                  } elseif ($totalTrackedMins > $catNormal) {
                    $rowBg = 'background:rgba(239,68,68,0.08);';
                    $rowBorder = 'box-shadow:inset 4px 0 0 #F87171;';
                    $delayBadge = ['text' => 'Delay', 'style' => 'background:rgba(239,68,68,0.16);color:#DC2626;'];
                  } else {
                    $rowBg = 'background:rgba(37,99,235,0.06);';
                    $rowBorder = 'box-shadow:inset 4px 0 0 #2563EB;';
                    $delayBadge = ['text' => 'Normal', 'style' => 'background:rgba(37,99,235,0.14);color:#2563EB;'];
                  }
                }
              @endphp
              @php
                $tCreatedIstForAttr = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                $tAssignedDateYmd = !empty($t->start_date)
                  ? \Carbon\Carbon::parse($t->start_date)->toDateString()
                  : ($tCreatedIstForAttr ? $tCreatedIstForAttr->toDateString() : '');
                $tCompletedDateYmd = ($t->status === 'Completed' && ($t->completed_at ?? $t->updated_at ?? null))
                  ? \Carbon\Carbon::parse($t->completed_at ?? $t->updated_at, 'UTC')->setTimezone('Asia/Kolkata')->toDateString()
                  : '';
                $tDueDateYmd = !empty($t->due_date) ? \Carbon\Carbon::parse($t->due_date)->toDateString() : '';
                $hideInitial = (($selectedAssigneeId ?? null) && (int) $t->assignee_id !== (int) $selectedAssigneeId)
                  || (($selectedCategoryId ?? null) && (int) $t->category_id !== (int) $selectedCategoryId);
              @endphp
              <tr class="task-time-row"
                  data-task-status="{{ $t->status }}"
                  data-status-group="{{ $t->status === 'Completed' ? 'completed' : 'active' }}"
                  data-assignee-id="{{ $t->assignee_id ?? '' }}"
                  data-category-id="{{ $t->category_id ?? '' }}"
                  data-assigned-date="{{ $tAssignedDateYmd }}"
                  data-completed-date="{{ $tCompletedDateYmd }}"
                  data-due-date="{{ $tDueDateYmd }}"
                  data-base-mins="{{ $actualMins }}"
                  data-started="{{ $runningIso ?? '' }}"
                  data-normal="{{ $catNormal }}"
                  data-delay="{{ $catDelay }}"
                  style="{{ $rowBg }}{{ $rowBorder }}{{ $hideInitial ? 'display:none;' : '' }}">
                <td class="text-center text-muted fw-600 tabular-nums task-row-num">{{ $loop->iteration }}</td>
                <td><a href="{{ route('tasks.show', $t->id) }}" class="code-pill text-decoration-none">{{ $t->code }}</a></td>
                <td>
                  <div class="fw-600 fs-13" style="line-height:1.25;">{{ $t->project_name }}</div>
                  <div class="fs-11 text-muted">{{ $t->project_code }}</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="tbl-entity-icon"><i class="bi bi-check2-square"></i></span>
                    <div>
                      <a href="{{ route('tasks.show', $t->id) }}" class="fw-600 text-body text-decoration-none d-inline-block" style="line-height:1.25;">{{ $t->title }}</a>
                      <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-1">
                        @if($t->category_name)
                          <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                        @endif
                        @if($delayBadge)
                          <span class="badge rounded-pill task-tier-badge" style="{{ $delayBadge['style'] }}font-size:10px;padding:2px 7px;">{{ $delayBadge['text'] }}</span>
                        @endif
                        @include('freelancers.partials.drive-links-badges', ['item' => $t])
                      </div>
                    </div>
                  </div>
                </td>
                <td>
                  @if($t->assignee_name)
                    <span class="d-inline-flex align-items-center gap-2">
                      <span class="avatar avatar-sm" style="background:{{ $t->avatar_color ?? '#2563EB' }};width:26px;height:26px;font-size:10px;">{{ strtoupper(substr($t->assignee_name, 0, 2)) }}</span>
                      <span class="fs-13">{{ $t->assignee_name }}</span>
                    </span>
                  @else
                    <span class="text-muted fs-12">Unassigned</span>
                  @endif
                </td>
                <td><span class="badge-soft badge-soft-{{ $prTone }}">{{ $t->priority }}</span></td>
                <td class="fs-12 tabular-nums">
                  @php
                    $tAssignedRaw = $t->start_date ?: null;
                    $tCreatedIst = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                    $tAssignedLabel = null;
                    if ($tAssignedRaw && $tCreatedIst && $tCreatedIst->toDateString() === \Carbon\Carbon::parse($tAssignedRaw)->toDateString()) {
                      $tAssignedLabel = $tCreatedIst->format('d-m-Y, h:i A');
                    } elseif ($tAssignedRaw) {
                      $tAssignedLabel = \Carbon\Carbon::parse($tAssignedRaw)->format('d-m-Y');
                    } elseif ($tCreatedIst) {
                      $tAssignedLabel = $tCreatedIst->format('d-m-Y, h:i A');
                    }
                    $tCompletedRaw = $t->status === 'Completed' ? ($t->completed_at ?? $t->updated_at ?? null) : null;
                    $tCompletedLabel = $tCompletedRaw ? \Carbon\Carbon::parse($tCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                  @endphp
                  @if($t->due_date)
                    <div class="fw-600">Due: {{ \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') }}</div>
                  @endif
                  @if($tAssignedLabel)
                    <div class="fs-11 text-muted">Assigned: {{ $tAssignedLabel }}</div>
                  @endif
                  @if($tCompletedLabel)
                    <div class="fs-11 text-success fw-600">Completed: {{ $tCompletedLabel }}</div>
                  @endif
                </td>
                <td><span class="tbl-count-chip">{{ $t->carry_forward_count }}x</span></td>
                <td>
                  <form method="POST" action="{{ route('tasks.status', $t->id) }}" class="mb-0">
                    @csrf
                    <select name="status" class="form-select form-select-sm" style="min-width:128px;font-weight:600;" onchange="this.form.submit()">
                      @foreach(['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed', 'On Hold'] as $st)
                        <option value="{{ $st }}" @selected($t->status === $st)>{{ $st }}</option>
                      @endforeach
                    </select>
                  </form>
                </td>
                <td class="text-end">
                  <div class="d-inline-flex gap-1">
                    <a href="{{ route('tasks.show', $t->id) }}" class="tbl-action-btn view" title="View Full Task Details"><i class="bi bi-eye"></i></a>
                    @if(auth()->user()->hasPermission('tasks.manage'))
                      @if($t->status !== 'Completed')
                        <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#cfModal{{ $t->id }}" title="Carry Forward (Keep Task ID)"><i class="bi bi-arrow-repeat"></i></button>
                      @endif
                      <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editTaskModal{{ $t->id }}" title="Edit Task"><i class="bi bi-pencil"></i></button>
                      <form method="POST" action="{{ route('tasks.destroy', $t->id) }}" data-confirm="Delete task {{ $t->code }}?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Delete Task"><i class="bi bi-trash"></i></button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
            <tr class="task-empty-filter-row" style="display:none;">
              <td colspan="10" class="text-center text-muted py-4">No tasks match the selected filter.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    </div>

    @if(auth()->user()->hasPermission('tasks.manage'))
      @foreach($tasks as $t)
        <!-- Carry-Forward Modal -->
        <div class="modal fade" id="cfModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
              <form method="POST" action="{{ route('tasks.carry-forward', $t->id) }}">
                @csrf
                <div class="modal-header">
                  <h6 class="modal-title fw-bold"><i class="bi bi-arrow-repeat text-primary"></i>Carry Forward {{ $t->code }}</h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                  <div class="fs-12 text-muted">Task ID <strong>{{ $t->code }}</strong> remains unchanged (never duplicated).</div>
                  <div>
                    <label class="form-label required">Revised Due Date</label>
                    <input type="date" name="revised_due_date" class="form-control" value="{{ now()->addDay()->toDateString() }}" required>
                  </div>
                  <div>
                    <label class="form-label">Reason</label>
                    <textarea name="reason" class="form-control" rows="2" placeholder="Optional note..."></textarea>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-sm btn-primary">Carry Forward</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- Edit Task Modal -->
        <div class="modal fade" id="editTaskModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
              <form method="POST" action="{{ route('tasks.update', $t->id) }}">
                @csrf @method('PUT')
                <div class="modal-header">
                  <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Edit Task — {{ $t->code }}</h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                  <div class="col-md-4"><label class="form-label required">Task Code</label><input type="text" name="code" class="form-control" value="{{ $t->code }}" required></div>
                  <div class="col-md-8"><label class="form-label required">Task Title</label><input type="text" name="title" class="form-control" value="{{ $t->title }}" required></div>
                  <div class="col-md-6"><label class="form-label required">Project</label><select name="project_id" class="form-select" required>@foreach($projects as $p)<option value="{{ $p->id }}" @selected($t->project_id == $p->id)>{{ $p->code }} — {{ $p->name }}</option>@endforeach</select></div>
                  <div class="col-md-6"><label class="form-label">Category</label><select name="category_id" class="form-select task-category-select"><option value="" data-duration="">No category</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" data-duration="{{ $cat->duration_minutes ?? '' }}" @selected($t->category_id == $cat->id)>{{ $cat->name }}</option>@endforeach</select></div>
                  <div class="col-md-4"><label class="form-label">Assignee</label><select name="assignee_id" class="form-select"><option value="">Unassigned</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected($t->assignee_id == $e->id)>{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select></div>
                  <div class="col-md-4"><label class="form-label">Assign Date</label><input type="date" name="start_date" class="form-control" value="{{ $t->start_date }}"></div>
                  <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="{{ $t->due_date }}"></div>
                  @php
                    $estTotalMins = (int) round(((float) ($t->estimated_hours ?? 0)) * 60);
                    $estH = $estTotalMins > 0 ? intdiv($estTotalMins, 60) : '';
                    $estM = $estTotalMins > 0 ? ($estTotalMins % 60) : '';
                  @endphp
                  <div class="col-md-4"><label class="form-label required">Priority</label><select name="priority" class="form-select" required>@foreach(['Low','Medium','High','Critical'] as $pr)<option @selected($t->priority===$pr)>{{ $pr }}</option>@endforeach</select></div>
                  <div class="col-md-4"><label class="form-label required">Status</label><select name="status" class="form-select" required>@foreach(['Backlog','To Do','In Progress','In Review','Testing','Completed','Overdue','On Hold'] as $st)<option @selected($t->status===$st)>{{ $st }}</option>@endforeach</select></div>
                  <div class="col-md-4">
                    <label class="form-label">Estimated Time</label>
                    <div class="input-group">
                      <input type="number" name="est_hours" class="form-control est-hours-input" min="0" max="999" value="{{ $estH }}" placeholder="0">
                      <span class="input-group-text">hr</span>
                      <input type="number" name="est_mins" class="form-control est-mins-input" min="0" max="59" value="{{ $estM }}" placeholder="0">
                      <span class="input-group-text">min</span>
                    </div>
                  </div>
                  <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2">{{ $t->description }}</textarea></div>
                  @include('freelancers.partials.drive-links-input', [
                    'links' => is_array($t->drive_links ?? null) ? $t->drive_links : (!empty($t->drive_links) ? json_decode($t->drive_links, true) : []),
                  ])
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                  <button type="submit" class="btn btn-sm btn-primary">Update Task</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    @endif
  @else
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
          <i class="bi bi-check2-square fs-3"></i>
        </div>
        <h6 class="fw-bold mb-1">No tasks found</h6>
        <p class="text-muted fs-13 mb-3">Create a task and assign it to an employee to track progress and deadlines.</p>
        @if(auth()->user()->hasPermission('tasks.manage') || auth()->user()->hasPermission('tasks.view'))
          <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTaskModal"><i class="bi bi-plus-lg me-1"></i>Create First Task</button>
        @endif
      </div>
    </div>
  @endif

  @if(auth()->user()->hasPermission('tasks.manage') || auth()->user()->hasPermission('tasks.view'))
  <!-- Add Task Modal -->
  <div class="modal fade" id="addTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('tasks.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-plus-square text-primary"></i>Create New Task</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Task Code</label><input type="text" name="code" class="form-control" value="{{ $nextCode }}" placeholder="TSK-201" required></div>
            <div class="col-md-8"><label class="form-label required">Task Title</label><input type="text" name="title" class="form-control" placeholder="e.g. Build Attendance Report Export" required></div>
            <div class="col-md-6"><label class="form-label required">Project</label><select name="project_id" class="form-select" required><option value="">Select project</option>@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach</select></div>
            <div class="col-md-6">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0">Category <span class="text-muted fs-11">(Optional)</span></label>
                @if(auth()->user()->hasPermission('tasks.manage'))
                  <a href="{{ route('task-categories.index') }}" class="fs-11 fw-600">+ Manage</a>
                @endif
              </div>
              <select name="category_id" class="form-select task-category-select"><option value="" data-duration="">No category (Optional)</option>@foreach($categories as $cat)<option value="{{ $cat->id }}" data-duration="{{ $cat->duration_minutes ?? '' }}">{{ $cat->name }}</option>@endforeach</select>
            </div>
            @php $myEmp = auth()->user()->employee(); @endphp
            @if(auth()->user()->hasPermission('tasks.manage'))
              <div class="col-md-4"><label class="form-label">Assignee</label><select name="assignee_id" class="form-select"><option value="">Unassigned</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->employee_code }})</option>@endforeach</select></div>
            @else
              <div class="col-md-4">
                <label class="form-label">Assignee</label>
                <input type="hidden" name="assignee_id" value="{{ $myEmp?->id }}">
                <input type="text" class="form-control bg-light" value="{{ $myEmp ? ($myEmp->first_name . ' ' . $myEmp->last_name) : auth()->user()->name }}" readonly>
              </div>
            @endif
            <div class="col-md-4"><label class="form-label">Assign Date</label><input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
            <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
            <div class="col-md-4"><label class="form-label required">Priority</label><select name="priority" class="form-select" required><option>Low</option><option selected>Medium</option><option>High</option><option>Critical</option></select></div>
            <div class="col-md-4"><label class="form-label required">Status</label><select name="status" class="form-select" required><option>Backlog</option><option selected>To Do</option><option>In Progress</option><option>In Review</option><option>Testing</option><option>Completed</option><option>On Hold</option></select></div>
            <div class="col-md-4">
              <label class="form-label">Estimated Time</label>
              <div class="input-group">
                <input type="number" name="est_hours" class="form-control est-hours-input" min="0" max="999" placeholder="0">
                <span class="input-group-text">hr</span>
                <input type="number" name="est_mins" class="form-control est-mins-input" min="0" max="59" placeholder="0">
                <span class="input-group-text">min</span>
              </div>
            </div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" placeholder="Task scope and acceptance criteria..."></textarea></div>
            @include('freelancers.partials.drive-links-input')
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Create Task</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
@endsection

@push('scripts')
<script>
  document.addEventListener('change', function (e) {
    if (!e.target.matches('.task-category-select')) return;
    const opt = e.target.options[e.target.selectedIndex];
    const mins = parseInt(opt?.dataset.duration || '', 10);
    if (isNaN(mins) || mins <= 0) return;
    const form = e.target.closest('form');
    if (!form) return;
    const hInput = form.querySelector('.est-hours-input');
    const mInput = form.querySelector('.est-mins-input');
    if (hInput) hInput.value = Math.floor(mins / 60);
    if (mInput) mInput.value = mins % 60;
  });

  // Multiple Drive / Reference Links add/remove (matches Freelancer modal behavior)
  document.addEventListener('click', function (e) {
    const addBtn = e.target.closest('.frl-add-link-btn');
    if (addBtn) {
      const group = addBtn.closest('.frl-links-group');
      const list = group?.querySelector('.frl-links-list');
      if (!list) return;
      const row = document.createElement('div');
      row.className = 'input-group input-group-sm frl-link-row';
      row.innerHTML = '<span class="input-group-text"><i class="bi bi-folder2-open text-primary"></i></span>'
        + '<input type="url" name="drive_links[]" class="form-control" placeholder="https://drive.google.com/...">'
        + '<button type="button" class="btn btn-outline-danger frl-remove-link-btn" title="Remove"><i class="bi bi-x-lg"></i></button>';
      list.appendChild(row);
      return;
    }

    const remBtn = e.target.closest('.frl-remove-link-btn');
    if (remBtn) {
      const group = remBtn.closest('.frl-links-group');
      const rows = group?.querySelectorAll('.frl-link-row');
      const row = remBtn.closest('.frl-link-row');
      if (rows && rows.length > 1) {
        row?.remove();
      } else if (row) {
        const inp = row.querySelector('input');
        if (inp) inp.value = '';
      }
    }
  });

  // Clickable KPI Cards, Active/Completed/All Tabs, Employee & Category filters update counts instantly
  (function () {
    const cards = document.querySelectorAll('#taskKpiFilterStrip .task-kpi-filter');
    const tabSection = document.getElementById('tasksTabSection');
    const rows = Array.from(document.querySelectorAll('tr.task-time-row'));
    const emptyRow = document.querySelector('tr.task-empty-filter-row');
    const totalBadge = document.getElementById('tasksTotalBadge');
    const assigneeSelect = document.getElementById('taskAssigneeFilter');
    const categorySelect = document.getElementById('taskCategoryFilter');
    const dateFieldSelect = document.getElementById('taskDateField');
    const dateFromInput = document.getElementById('taskDateFrom');
    const dateToInput = document.getElementById('taskDateTo');
    const liveResetBtn = document.getElementById('taskLiveResetBtn');
    const tabButtons = tabSection ? Array.from(tabSection.querySelectorAll('.task-status-tab')) : [];
    const activeCountBadge = tabSection?.querySelector('.task-tab-count[data-count-for="active"]');
    const completedCountBadge = tabSection?.querySelector('.task-tab-count[data-count-for="completed"]');
    const allCountBadge = tabSection?.querySelector('.task-tab-count[data-count-for="all"]');

    const kpiTotalEl = document.getElementById('taskKpiTotal');
    const kpiInProgressEl = document.getElementById('taskKpiInProgress');
    const kpiOverdueEl = document.getElementById('taskKpiOverdue');
    const kpiCompletedEl = document.getElementById('taskKpiCompleted');

    let currentMode = tabButtons.find(b => b.classList.contains('active'))?.dataset.filter || 'active';
    let currentIsExact = false;

    function updateTabButtons(activeFilter) {
      tabButtons.forEach(btn => {
        const isActive = btn.dataset.filter === activeFilter;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#2563EB' : 'transparent';
        btn.style.color = isActive ? '#fff' : '#475569';
        btn.style.boxShadow = isActive ? '0 2px 8px rgba(37, 99, 235, 0.25)' : 'none';
      });
    }

    function applyTaskFilter(filterMode, isExactStatus = false, syncUrl = false) {
      currentMode = filterMode;
      currentIsExact = isExactStatus;

      const assigneeVal = assigneeSelect ? assigneeSelect.value : '';
      const categoryVal = categorySelect ? categorySelect.value : '';
      const dateFieldVal = dateFieldSelect ? dateFieldSelect.value : 'assigned';
      const dateFromVal = dateFromInput ? dateFromInput.value : '';
      const dateToVal = dateToInput ? dateToInput.value : '';
      const hasDateFilter = Boolean(dateFromVal || dateToVal);

      let scopedTotal = 0;
      let scopedActive = 0;
      let scopedCompleted = 0;
      let scopedInProgress = 0;
      let scopedOverdue = 0;
      let visibleTotal = 0;

      rows.forEach(row => {
        const matchesAssignee = !assigneeVal || row.dataset.assigneeId === assigneeVal;
        const matchesCategory = !categoryVal || row.dataset.categoryId === categoryVal;
        let matchesDate = true;
        if (hasDateFilter) {
          const rowDate = dateFieldVal === 'completed'
            ? (row.dataset.completedDate || '')
            : (dateFieldVal === 'due' ? (row.dataset.dueDate || '') : (row.dataset.assignedDate || ''));
          if (!rowDate) matchesDate = false;
          else {
            if (dateFromVal && rowDate < dateFromVal) matchesDate = false;
            if (dateToVal && rowDate > dateToVal) matchesDate = false;
          }
        }
        const matchesScope = matchesAssignee && matchesCategory && matchesDate;

        if (matchesScope) {
          scopedTotal++;
          if (row.dataset.taskStatus === 'Completed') scopedCompleted++;
          else scopedActive++;
          if (row.dataset.taskStatus === 'In Progress') scopedInProgress++;
          if (row.dataset.taskStatus === 'Overdue') scopedOverdue++;
        }

        const matchesStatus = isExactStatus
          ? (filterMode === 'all' || row.dataset.taskStatus === filterMode)
          : (filterMode === 'all' || row.dataset.statusGroup === filterMode);

        const match = matchesScope && matchesStatus;
        row.style.display = match ? '' : 'none';
        if (match) {
          visibleTotal++;
          const numCell = row.querySelector('.task-row-num');
          if (numCell) numCell.textContent = String(visibleTotal);
        }
      });

      if (emptyRow) emptyRow.style.display = visibleTotal === 0 ? '' : 'none';
      if (totalBadge) totalBadge.textContent = visibleTotal + ' Task(s)';

      if (activeCountBadge) activeCountBadge.textContent = String(scopedActive);
      if (completedCountBadge) completedCountBadge.textContent = String(scopedCompleted);
      if (allCountBadge) allCountBadge.textContent = String(scopedTotal);

      if (kpiTotalEl) kpiTotalEl.textContent = String(scopedTotal);
      if (kpiInProgressEl) kpiInProgressEl.textContent = String(scopedInProgress);
      if (kpiOverdueEl) kpiOverdueEl.textContent = String(scopedOverdue);
      if (kpiCompletedEl) kpiCompletedEl.textContent = String(scopedCompleted);

      if (liveResetBtn) {
        liveResetBtn.classList.toggle('d-none', !assigneeVal && !categoryVal && !hasDateFilter);
      }

      if (syncUrl) {
        const url = new URL(window.location.href);
        if (assigneeVal) url.searchParams.set('assignee_id', assigneeVal);
        else url.searchParams.delete('assignee_id');
        if (categoryVal) url.searchParams.set('category_id', categoryVal);
        else url.searchParams.delete('category_id');
        if (hasDateFilter) {
          url.searchParams.set('date_field', dateFieldVal);
          if (dateFromVal) url.searchParams.set('date_from', dateFromVal);
          else url.searchParams.delete('date_from');
          if (dateToVal) url.searchParams.set('date_to', dateToVal);
          else url.searchParams.delete('date_to');
        } else {
          url.searchParams.delete('date_field');
          url.searchParams.delete('date_from');
          url.searchParams.delete('date_to');
        }
        window.history.replaceState({}, '', url.toString());
      }

      if (!isExactStatus) {
        updateTabButtons(filterMode);
      } else {
        updateTabButtons(filterMode === 'Completed' ? 'completed' : 'all');
      }
    }

    if (tabButtons.length) {
      applyTaskFilter(currentMode, false, false);

      tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          cards.forEach(c => {
            c.classList.remove('active');
            c.style.boxShadow = '';
          });
          applyTaskFilter(btn.dataset.filter || 'active', false, false);
        });
      });
    }

    if (assigneeSelect) {
      assigneeSelect.addEventListener('change', () => applyTaskFilter(currentMode, currentIsExact, true));
    }
    if (categorySelect) {
      categorySelect.addEventListener('change', () => applyTaskFilter(currentMode, currentIsExact, true));
    }
    if (dateFieldSelect) {
      dateFieldSelect.addEventListener('change', () => {
        if (dateFieldSelect.value === 'completed' && (dateFromInput?.value || dateToInput?.value)) {
          applyTaskFilter('completed', false, true);
        } else {
          applyTaskFilter(currentMode, currentIsExact, true);
        }
      });
    }
    if (dateFromInput) {
      dateFromInput.addEventListener('change', () => applyTaskFilter(currentMode, currentIsExact, true));
    }
    if (dateToInput) {
      dateToInput.addEventListener('change', () => applyTaskFilter(currentMode, currentIsExact, true));
    }

    cards.forEach(card => {
      card.addEventListener('click', () => {
        const targetStatus = card.dataset.filterStatus;
        cards.forEach(c => {
          c.classList.remove('active');
          c.style.boxShadow = '';
        });
        card.classList.add('active');
        card.style.boxShadow = '0 0 0 2px #2563EB';
        applyTaskFilter(targetStatus, true, false);
      });
    });
  })();
</script>
@endpush
