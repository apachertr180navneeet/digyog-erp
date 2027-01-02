@extends('layouts.app')
@php
  $section = $activeSection ?? 'freelancers';
  $pageMeta = match($section) {
    'projects' => ['title' => 'Freelance Projects', 'sub' => 'Project-basis freelance contracts, agreed payouts, and payment tracking.'],
    'tasks' => ['title' => 'Freelance Tasks', 'sub' => 'Task-basis freelance work, quantity × category rates, and payouts.'],
    'categories' => ['title' => 'Freelance Categories', 'sub' => 'Preset categories and default payment rates (₹) for projects and tasks.'],
    default => ['title' => 'Freelancers', 'sub' => 'Admin-only independent freelancer directory, login accounts, and payout summary.'],
  };
@endphp
@section('title', $pageMeta['title'])
@section('subtitle', $pageMeta['sub'])

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    @if($section === 'categories')
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-tags me-1"></i>Add Category
      </button>
    @elseif($section === 'tasks')
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
        <i class="bi bi-check2-square me-1"></i>Assign Task
      </button>
    @elseif($section === 'projects')
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignProjectModal">
        <i class="bi bi-kanban me-1"></i>Assign Project
      </button>
    @else
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFreelancerModal">
        <i class="bi bi-person-plus-fill me-1"></i>Register Freelancer
      </button>
    @endif
  </div>
@endsection

@section('content')
  @php
    $paidPct = $stats['total_agreed'] > 0 ? min(100, round(($stats['total_paid'] / $stats['total_agreed']) * 100)) : 0;
  @endphp

  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <a href="{{ route('freelancers.index') }}" class="text-decoration-none text-reset">
        <div class="kpi-card">
          <div class="kpi-top">
            <div><div class="kpi-label">Registered Freelancers</div><div class="kpi-value">{{ $stats['total'] }}</div></div>
            <div class="kpi-icon primary"><i class="bi bi-person-workspace"></i></div>
          </div>
          <div class="kpi-meta"><span class="text-success fw-600">{{ $stats['active'] }} Active</span> • Separate logins</div>
        </div>
      </a>
    </div>
    <div class="col-xl-3 col-sm-6">
      <a href="{{ route('freelancers.projects') }}" class="text-decoration-none text-reset">
        <div class="kpi-card">
          <div class="kpi-top">
            <div><div class="kpi-label">Projects &amp; Tasks</div><div class="kpi-value" id="frlKpiProjectsTasks">{{ $stats['assigned_projects'] }} / {{ $stats['assigned_tasks'] }}</div></div>
            <div class="kpi-icon info"><i class="bi bi-kanban"></i></div>
          </div>
          <div class="kpi-meta" id="frlKpiProjectsTasksMeta">{{ $stats['assigned_projects'] }} Project(s) • {{ $stats['assigned_tasks'] }} Task(s)</div>
        </div>
      </a>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Agreed (₹)</div><div class="kpi-value tabular-nums" id="frlKpiAgreed">₹{{ number_format($stats['total_agreed'], 0) }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-currency-rupee"></i></div>
        </div>
        <div class="kpi-meta" id="frlKpiPaidMeta">Paid: ₹{{ number_format($stats['total_paid'], 0) }} ({{ $paidPct }}%)</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <a href="{{ route('freelancers.tasks') }}" class="text-decoration-none text-reset">
        <div class="kpi-card">
          <div class="kpi-top">
            <div><div class="kpi-label">Pending Payout (₹)</div><div class="kpi-value text-danger tabular-nums" id="frlKpiPending">₹{{ number_format($stats['total_pending'], 0) }}</div></div>
            <div class="kpi-icon danger"><i class="bi bi-wallet2"></i></div>
          </div>
          <div class="kpi-meta">Project + Task balance payable</div>
        </div>
      </a>
    </div>
  </div>

  @if($section === 'freelancers')
    <!-- Filter Toolbar -->
    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" action="{{ route('freelancers.index') }}" class="d-flex flex-wrap gap-2 align-items-center w-100">
          <div class="input-group input-group-sm" style="max-width:260px;">
            <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, code, skill...">
          </div>
          <select name="status" class="form-select form-select-sm" style="width:auto;min-width:120px;padding-right:2rem;">
            <option value="">All Status</option>
            <option value="Active" @selected(request('status') === 'Active')>Active</option>
            <option value="Inactive" @selected(request('status') === 'Inactive')>Inactive</option>
          </select>
          <button type="submit" class="btn btn-sm btn-primary">Filter</button>
          @if(request('q') || request('status'))
            <a href="{{ route('freelancers.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
          <span class="ms-lg-auto badge-soft badge-soft-primary">{{ $freelancers->count() }} Freelancer(s)</span>
        </form>
      </div>
    </div>

    <!-- SECTION 1: Freelancers Directory -->
    <div>
      @if($freelancers->isNotEmpty())
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-erp mb-0">
              <thead>
                <tr>
                  <th style="width:46px;" class="text-center">#</th>
                  <th>Code</th>
                  <th>Freelancer &amp; Login</th>
                  <th>Specialization &amp; UPI</th>
                  <th>Default Rate</th>
                  <th>Projects / Tasks</th>
                  <th>Payment Progress</th>
                  <th>Status</th>
                  <th class="text-end" style="width:155px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($freelancers as $f)
                  @php
                    $fullName = trim($f->first_name . ' ' . ($f->last_name ?? ''));
                    $agreed = (float) $f->total_agreed;
                    $paid = (float) $f->total_paid;
                    $pending = (float) ($f->total_pending ?? 0);
                    $pct = $agreed > 0 ? min(100, round(($paid / $agreed) * 100)) : 0;
                  @endphp
                  <tr>
                    <td class="text-center text-muted fw-600 tabular-nums">{{ $loop->iteration }}</td>
                    <td><span class="code-pill">{{ $f->freelancer_code }}</span></td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <span class="avatar avatar-sm" style="background:{{ $f->avatar_color ?? '#2563EB' }};width:34px;height:34px;font-size:11px;">
                          {{ strtoupper(substr($f->first_name, 0, 1) . substr($f->last_name ?: $f->first_name, 0, 1)) }}
                        </span>
                        <div>
                          <a href="{{ route('freelancers.show', $f->id) }}" class="fw-600 text-decoration-none d-block" style="line-height:1.25;">{{ $fullName }}</a>
                          <div class="fs-11 text-muted">{{ $f->email }} @if($f->phone) • {{ $f->phone }} @endif</div>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div class="fw-500 fs-13">{{ $f->specialization ?: 'General Freelancer' }}</div>
                      @if($f->upi_id)
                        <div class="fs-11 text-muted">UPI: {{ $f->upi_id }}</div>
                      @endif
                    </td>
                    <td class="tabular-nums fs-13">
                      <span class="fw-600">₹{{ number_format((float) $f->default_rate, 0) }}</span>
                      <span class="text-muted fs-11">/ {{ $f->rate_type }}</span>
                    </td>
                    <td>
                      <span class="tbl-count-chip">{{ $f->projects_count }}P</span>
                      <span class="tbl-count-chip">{{ $f->tasks_count }}T</span>
                    </td>
                    <td style="min-width:155px;">
                      <div class="d-flex justify-content-between fs-11 tabular-nums mb-1">
                        <span class="fw-600">₹{{ number_format($agreed, 0) }}</span>
                        <span class="{{ $pending > 0 ? 'text-danger' : 'text-success' }}">Due: ₹{{ number_format($pending, 0) }}</span>
                      </div>
                      <div class="progress" style="height:5px;">
                        <div class="progress-bar {{ $pending == 0 && $agreed > 0 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $pct }}%"></div>
                      </div>
                    </td>
                    <td>
                      <form method="POST" action="{{ route('freelancers.toggle', $f->id) }}" class="mb-0">
                        @csrf
                        <button type="submit" class="badge-soft border-0 {{ $f->status === 'Active' ? 'badge-soft-success' : 'badge-soft-secondary' }}" title="Click to toggle status">
                          {{ $f->status }}
                        </button>
                      </form>
                    </td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <a href="{{ route('freelancers.show', $f->id) }}" class="tbl-action-btn view" title="View Ledger & Work"><i class="bi bi-eye"></i></a>
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editFreelancerModal{{ $f->id }}" title="Edit Freelancer"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('freelancers.destroy', $f->id) }}" data-confirm="Delete freelancer {{ $fullName }} and their login account?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Delete Freelancer"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:64px;height:64px;background:rgba(37,99,235,0.1);color:#2563EB;">
              <i class="bi bi-person-workspace fs-2"></i>
            </div>
            <h6 class="fw-bold mb-1">No freelancers registered yet</h6>
            <p class="text-muted fs-13 mb-3">Register freelancers separately from employees, give them login access, and assign project-basis or task-basis work.</p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addFreelancerModal">
              <i class="bi bi-person-plus-fill me-1"></i>Register First Freelancer
            </button>
          </div>
        </div>
      @endif
    </div>
  @endif

  @if($section === 'projects')
    <!-- SECTION 2: Project Basis -->
    @php
      $activeProjectsCount = $assignments->where('work_status', '!=', 'Completed')->count();
      $completedProjectsCount = $assignments->where('work_status', 'Completed')->count();
    @endphp
    <div class="frl-tab-section" data-frl-section="projects">
      @if($assignments->isNotEmpty())
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="nav frl-seg-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:4px;border-radius:10px;display:inline-flex;flex-wrap:wrap;gap:4px;">
            <button type="button" class="nav-link btn btn-sm border-0 active frl-status-tab" data-filter="active" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
              Active <span class="badge rounded-pill bg-white text-primary ms-1 frl-tab-count" data-count-for="active">{{ $activeProjectsCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-status-tab" data-filter="completed" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
              Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 frl-tab-count" data-count-for="completed">{{ $completedProjectsCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-status-tab" data-filter="all" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
              All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 frl-tab-count" data-count-for="all">{{ $assignments->count() }}</span>
            </button>
          </div>
        </div>
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-erp mb-0">
              <thead>
                <tr>
                  <th style="width:46px;" class="text-center">#</th>
                  <th>Freelance Project</th>
                  <th>Freelancer</th>
                  <th>Role &amp; Due</th>
                  <th>Terms</th>
                  <th>Agreed / Paid / Due</th>
                  <th>Pay Status</th>
                  <th>Work Status</th>
                  <th class="text-end" style="width:140px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($assignments as $a)
                  @php
                    $fName = trim($a->first_name . ' ' . ($a->last_name ?? ''));
                    $dueAmt = max(0, (float) $a->agreed_amount - (float) $a->paid_amount);
                    $payTone = match($a->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
                    $workTone = match($a->work_status) { 'Completed' => 'success', 'In Progress' => 'primary', 'In Review' => 'warning', default => 'secondary' };
                    $statusGroup = $a->work_status === 'Completed' ? 'completed' : 'active';
                  @endphp
                  <tr class="frl-filter-row" data-status-group="{{ $statusGroup }}" @if($statusGroup === 'completed') style="display:none;" @endif>
                    <td class="text-center text-muted fw-600 tabular-nums frl-row-num">{{ $loop->iteration }}</td>
                    <td>
                      <div class="fw-600 fs-13">{{ $a->project_name }}</div>
                      <div class="fs-11 text-muted d-flex align-items-center gap-2">
                        <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $a->project_code }}</span>
                        @if(!empty($a->category_name))
                          <span class="badge rounded-pill" style="background:{{ $a->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $a->category_name }}</span>
                        @endif
                        @if($a->client_name)<span>{{ $a->client_name }}</span>@endif
                        @include('freelancers.partials.drive-links-badges', ['item' => $a])
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('freelancers.show', $a->freelancer_id) }}" class="fw-600 text-decoration-none fs-13">{{ $fName }}</a>
                      <div class="fs-11 text-muted">{{ $a->freelancer_code }}</div>
                    </td>
                    <td class="fs-12">
                      <div class="fw-600">{{ $a->role_title ?: 'Freelance Deliverable' }}</div>
                      @if($a->due_date)
                        <div class="text-muted tabular-nums">Due: {{ \Carbon\Carbon::parse($a->due_date)->format('d-m-Y') }}</div>
                      @endif
                    </td>
                    <td>
                      <span class="badge-soft badge-soft-info">{{ $a->payment_type }}</span>
                      @if(($a->qty ?? 1) > 1)<div class="fs-11 text-muted mt-1">Qty: {{ $a->qty }}</div>@endif
                    </td>
                    <td class="tabular-nums fs-12">
                      <div class="fw-600">₹{{ number_format((float) $a->agreed_amount, 0) }}</div>
                      <div class="text-success">Paid: ₹{{ number_format((float) $a->paid_amount, 0) }}</div>
                      @if($dueAmt > 0)<div class="text-danger">Due: ₹{{ number_format($dueAmt, 0) }}</div>@endif
                    </td>
                    <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $a->payment_status }}</span></td>
                    <td><span class="badge-soft badge-soft-{{ $workTone }}">{{ $a->work_status }}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#payAssignmentModal{{ $a->id }}" title="Record Payment"><i class="bi bi-currency-rupee"></i></button>
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editAssignmentModal{{ $a->id }}" title="Edit Project"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('freelancers.assignments.destroy', $a->id) }}" data-confirm="Remove project {{ $a->project_code }} for {{ $fName }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Remove Project"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
                <tr class="frl-empty-filter-row" style="display:none;">
                  <td colspan="9" class="text-center text-muted py-4">No freelance projects in this tab.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <h6 class="fw-bold mb-1">No project-basis assignments yet</h6>
            <p class="text-muted fs-13 mb-3">Assign a separate freelance project and define agreed payment terms.</p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignProjectModal">
              <i class="bi bi-kanban me-1"></i>Assign Project
            </button>
          </div>
        </div>
      @endif
    </div>
  @endif

  @if($section === 'tasks')
    <!-- SECTION 3: Task Basis -->
    @php
      $initialFreelancerId = $selectedFreelancerId ?? null;
      $initialScopedTasks = $initialFreelancerId ? $tasks->where('freelancer_id', $initialFreelancerId) : $tasks;
      $activeTasksCount = $initialScopedTasks->where('work_status', '!=', 'Completed')->count();
      $completedTasksCount = $initialScopedTasks->where('work_status', 'Completed')->count();
    @endphp
    <div class="frl-tab-section" data-frl-section="tasks">
      @if($tasks->isNotEmpty())
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="nav frl-seg-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:4px;border-radius:10px;display:inline-flex;flex-wrap:wrap;gap:4px;">
              <button type="button" class="nav-link btn btn-sm border-0 active frl-status-tab" data-filter="active" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
                Active <span class="badge rounded-pill bg-white text-primary ms-1 frl-tab-count" data-count-for="active">{{ $activeTasksCount }}</span>
              </button>
              <button type="button" class="nav-link btn btn-sm border-0 frl-status-tab" data-filter="completed" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
                Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 frl-tab-count" data-count-for="completed">{{ $completedTasksCount }}</span>
              </button>
              <button type="button" class="nav-link btn btn-sm border-0 frl-status-tab" data-filter="all" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
                All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 frl-tab-count" data-count-for="all">{{ $initialScopedTasks->count() }}</span>
              </button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <div class="input-group input-group-sm" style="width:auto;min-width:225px;">
                <span class="input-group-text bg-white"><i class="bi bi-funnel text-primary"></i></span>
                <select class="form-select form-select-sm frl-freelancer-filter" aria-label="Filter by Freelancer">
                  <option value="">All Freelancers</option>
                  @foreach(($allFreelancers ?? $freelancers) as $af)
                    @php $afName = trim($af->first_name . ' ' . ($af->last_name ?? '')); @endphp
                    <option value="{{ $af->id }}" @selected((int) $initialFreelancerId === (int) $af->id)>
                      {{ $afName }} ({{ $af->freelancer_code }})
                    </option>
                  @endforeach
                </select>
              </div>
              @php
                $frlDateField = in_array(request('date_field'), ['assigned', 'completed', 'due'], true) ? request('date_field') : 'assigned';
                $frlDateFrom = (string) request('date_from', '');
                $frlDateTo = (string) request('date_to', '');
                $hasFrlInitialFilter = (bool) ($initialFreelancerId || $frlDateFrom !== '' || $frlDateTo !== '');
              @endphp
              <div class="input-group input-group-sm" style="width:auto;">
                <span class="input-group-text bg-white" title="Date Filter Type"><i class="bi bi-calendar3 text-primary"></i></span>
                <select class="form-select form-select-sm frl-date-field" style="width:auto;min-width:118px;padding-right:1.75rem;" aria-label="Filter Date Type">
                  <option value="assigned" @selected($frlDateField === 'assigned')>Assigned</option>
                  <option value="completed" @selected($frlDateField === 'completed')>Completed</option>
                  <option value="due" @selected($frlDateField === 'due')>Due Date</option>
                </select>
                <input type="date" class="form-control form-control-sm frl-date-from" value="{{ $frlDateFrom }}" style="width:136px;" title="From Date" aria-label="From Date">
                <input type="date" class="form-control form-control-sm frl-date-to" value="{{ $frlDateTo }}" style="width:136px;" title="To Date" aria-label="To Date">
              </div>
              <button type="button" class="btn btn-sm btn-outline-secondary frl-freelancer-reset {{ $hasFrlInitialFilter ? '' : 'd-none' }}">
                <i class="bi bi-x-lg me-1"></i>Reset
              </button>
            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 fs-12 tabular-nums" id="frlVisibleSummary">
            <span class="badge-soft badge-soft-primary">Agreed: <strong class="ms-1 frl-vis-agreed">₹0</strong></span>
            <span class="badge-soft badge-soft-success">Paid: <strong class="ms-1 frl-vis-paid">₹0</strong></span>
            <span class="badge-soft badge-soft-danger">Due: <strong class="ms-1 frl-vis-due">₹0</strong></span>
          </div>
        </div>
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-erp mb-0">
              <thead>
                <tr>
                  <th style="width:46px;" class="text-center">#</th>
                  <th>Task</th>
                  <th>Freelancer</th>
                  <th>Project (Optional)</th>
                  <th>Priority &amp; Due</th>
                  <th>Agreed / Paid / Due</th>
                  <th>Pay Status</th>
                  <th>Work Status</th>
                  <th class="text-end" style="width:140px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($tasks as $t)
                  @php
                    $fName = trim($t->first_name . ' ' . ($t->last_name ?? ''));
                    $dueAmt = max(0, (float) $t->agreed_amount - (float) $t->paid_amount);
                    $payTone = match($t->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
                    $workTone = match($t->work_status) { 'Completed' => 'success', 'In Progress' => 'primary', 'In Review' => 'warning', default => 'secondary' };
                    $prTone = match($t->priority) { 'Critical' => 'danger', 'High' => 'warning', 'Medium' => 'info', default => 'secondary' };
                    $ftCreatedIstAttr = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                    $ftAssignedYmd = !empty($t->assigned_date)
                      ? \Carbon\Carbon::parse($t->assigned_date)->toDateString()
                      : ($ftCreatedIstAttr ? $ftCreatedIstAttr->toDateString() : '');
                    $ftCompletedYmd = ($t->work_status === 'Completed' && ($t->completed_at ?? $t->updated_at ?? null))
                      ? \Carbon\Carbon::parse($t->completed_at ?? $t->updated_at, 'UTC')->setTimezone('Asia/Kolkata')->toDateString()
                      : '';
                    $ftDueYmd = !empty($t->due_date) ? \Carbon\Carbon::parse($t->due_date)->toDateString() : '';
                    $statusGroup = $t->work_status === 'Completed' ? 'completed' : 'active';
                    $hideInitial = ($statusGroup === 'completed') || ($initialFreelancerId && (int) $t->freelancer_id !== (int) $initialFreelancerId);
                  @endphp
                  <tr class="frl-filter-row"
                      data-status-group="{{ $statusGroup }}"
                      data-freelancer-id="{{ $t->freelancer_id }}"
                      data-assigned-date="{{ $ftAssignedYmd }}"
                      data-completed-date="{{ $ftCompletedYmd }}"
                      data-due-date="{{ $ftDueYmd }}"
                      data-agreed="{{ (float) $t->agreed_amount }}"
                      data-paid="{{ (float) $t->paid_amount }}"
                      data-due="{{ $dueAmt }}"
                      @if($hideInitial) style="display:none;" @endif>
                    <td class="text-center text-muted fw-600 tabular-nums frl-row-num">{{ $loop->iteration }}</td>
                    <td>
                      <a href="{{ route('freelancers.tasks.show', $t->id) }}" class="fw-600 fs-13 text-body text-decoration-none d-inline-block">{{ $t->task_title }}</a>
                      @if(!empty($t->description))
                        <div class="fs-11 text-muted mt-1">{{ \Illuminate\Support\Str::limit($t->description, 90) }}</div>
                      @endif
                      <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                        <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $t->task_code }}</span>
                        @if(!empty($t->category_name))
                          <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                        @endif
                        @include('freelancers.partials.drive-links-badges', ['item' => $t])
                      </div>
                    </td>
                    <td>
                      <a href="{{ route('freelancers.show', $t->freelancer_id) }}" class="fw-600 text-decoration-none fs-13">{{ $fName }}</a>
                      <div class="fs-11 text-muted">{{ $t->freelancer_code }}</div>
                    </td>
                    <td class="fs-12">
                      @if($t->project_name)
                        <div class="fw-600">{{ $t->project_name }}</div>
                        <div class="text-muted">{{ $t->project_code }}</div>
                      @else
                        <span class="text-muted">Standalone Task</span>
                      @endif
                    </td>
                    <td class="fs-12">
                      @php
                        $ftCreatedIst = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                        $ftAssignedLabel = (!empty($t->assigned_date) && $ftCreatedIst && $ftCreatedIst->toDateString() === \Carbon\Carbon::parse($t->assigned_date)->toDateString())
                          ? $ftCreatedIst->format('d-m-Y, h:i A')
                          : (!empty($t->assigned_date) ? \Carbon\Carbon::parse($t->assigned_date)->format('d-m-Y') : ($ftCreatedIst ? $ftCreatedIst->format('d-m-Y, h:i A') : null));
                        $ftCompletedRaw = $t->work_status === 'Completed' ? ($t->completed_at ?? $t->updated_at ?? null) : null;
                        $ftCompletedLabel = $ftCompletedRaw ? \Carbon\Carbon::parse($ftCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                      @endphp
                      <span class="badge-soft badge-soft-{{ $prTone }}">{{ $t->priority }}</span>
                      @if(($t->qty ?? 1) > 1)<span class="badge-soft badge-soft-secondary ms-1">Qty: {{ $t->qty }}</span>@endif
                      @if($t->due_date)
                        <div class="text-muted tabular-nums mt-1">Due: {{ \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') }}</div>
                      @endif
                      @if($ftAssignedLabel)
                        <div class="fs-11 text-muted tabular-nums {{ !$t->due_date ? 'mt-1' : '' }}">Assigned: {{ $ftAssignedLabel }}</div>
                      @endif
                      @if($ftCompletedLabel)
                        <div class="fs-11 text-success fw-600 tabular-nums">Completed: {{ $ftCompletedLabel }}</div>
                      @endif
                    </td>
                    <td class="tabular-nums fs-12">
                      <div class="fw-600">₹{{ number_format((float) $t->agreed_amount, 0) }}</div>
                      <div class="text-success">Paid: ₹{{ number_format((float) $t->paid_amount, 0) }}</div>
                      @if($dueAmt > 0)<div class="text-danger">Due: ₹{{ number_format($dueAmt, 0) }}</div>@endif
                    </td>
                    <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $t->payment_status }}</span></td>
                    <td><span class="badge-soft badge-soft-{{ $workTone }}">{{ $t->work_status }}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <a href="{{ route('freelancers.tasks.show', $t->id) }}" class="tbl-action-btn view" title="View Task Details & Links"><i class="bi bi-eye"></i></a>
                        <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#payTaskModal{{ $t->id }}" title="Record Task Payment"><i class="bi bi-currency-rupee"></i></button>
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editTaskModal{{ $t->id }}" title="Edit Task"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('freelancers.tasks.destroy', $t->id) }}" data-confirm="Remove task {{ $t->task_code }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Remove Task"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
                <tr class="frl-empty-filter-row" style="display:none;">
                  <td colspan="9" class="text-center text-muted py-4">No freelance tasks match the selected filter.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <h6 class="fw-bold mb-1">No task-basis assignments yet</h6>
            <p class="text-muted fs-13 mb-3">Assign individual tasks on task-basis with fixed per-task payout.</p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
              <i class="bi bi-check2-square me-1"></i>Assign First Task
            </button>
          </div>
        </div>
      @endif
    </div>
  @endif

  @if($section === 'categories')
    <!-- SECTION 4: Freelance Categories -->
    <div>
      @if($categories->isNotEmpty())
        <div class="card border-0 shadow-sm">
          <div class="table-responsive">
            <table class="table table-erp mb-0">
              <thead>
                <tr>
                  <th style="width:46px;" class="text-center">#</th>
                  <th>Category Name</th>
                  <th>Applies To</th>
                  <th>Default Payment (₹)</th>
                  <th>Payment Type</th>
                  <th>Status</th>
                  <th class="text-end" style="width:120px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($categories as $cat)
                  <tr>
                    <td class="text-center text-muted fw-600 tabular-nums">{{ $loop->iteration }}</td>
                    <td>
                      <span class="badge rounded-pill" style="background:{{ $cat->color ?? '#2563EB' }};color:#fff;font-size:12px;padding:5px 12px;">
                        {{ $cat->name }}
                      </span>
                    </td>
                    <td><span class="badge-soft badge-soft-info">{{ $cat->category_type }}</span></td>
                    <td class="fw-bold tabular-nums">₹{{ number_format((float) $cat->default_payment, 0) }}</td>
                    <td><span class="badge-soft badge-soft-primary">{{ $cat->payment_type }}</span></td>
                    <td><span class="badge-soft {{ $cat->is_active ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ $cat->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editCategoryModal{{ $cat->id }}" title="Edit Category"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('freelancers.categories.destroy', $cat->id) }}" data-confirm="Delete category {{ $cat->name }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Delete Category"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @else
        <div class="card border-0 shadow-sm">
          <div class="card-body text-center py-5">
            <h6 class="fw-bold mb-1">No freelance categories yet</h6>
            <p class="text-muted fs-13 mb-3">Create categories with preset payment (₹) so assigning projects &amp; tasks auto-fills the payment.</p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
              <i class="bi bi-tags me-1"></i>Add First Category
            </button>
          </div>
        </div>
      @endif
    </div>
  @endif

  <!-- Edit Freelancer Modals -->
  @foreach($freelancers as $f)
    <div class="modal fade" id="editFreelancerModal{{ $f->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.update', $f->id) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Freelancer — {{ $f->freelancer_code }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-md-4"><label class="form-label required">Code</label><input type="text" name="freelancer_code" class="form-control" value="{{ $f->freelancer_code }}" required></div>
              <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" value="{{ $f->first_name }}" required></div>
              <div class="col-md-4"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" value="{{ $f->last_name }}"></div>
              <div class="col-md-6"><label class="form-label required">Login Email</label><input type="email" name="email" class="form-control" value="{{ $f->email }}" required></div>
              <div class="col-md-6"><label class="form-label">New Password <span class="text-muted fs-11">(Leave blank to keep)</span></label><input type="password" name="password" class="form-control" placeholder="Min 6 characters"></div>
              <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="{{ $f->phone }}"></div>
              <div class="col-md-4"><label class="form-label">Specialization</label><input type="text" name="specialization" class="form-control" value="{{ $f->specialization }}"></div>
              <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="Active" @selected($f->status === 'Active')>Active</option><option value="Inactive" @selected($f->status === 'Inactive')>Inactive</option></select></div>
              <div class="col-md-4"><label class="form-label">Default Rate (₹)</label><input type="number" step="0.01" name="default_rate" class="form-control" value="{{ $f->default_rate }}"></div>
              <div class="col-md-4"><label class="form-label">Rate Type</label><select name="rate_type" class="form-select">@foreach(['Fixed','Hourly','Per Project'] as $rt)<option @selected($f->rate_type === $rt)>{{ $rt }}</option>@endforeach</select></div>
              <div class="col-md-4"><label class="form-label">UPI ID</label><input type="text" name="upi_id" class="form-control" value="{{ $f->upi_id }}"></div>
              <div class="col-md-6"><label class="form-label">Portfolio Link</label><input type="url" name="portfolio_link" class="form-control" value="{{ $f->portfolio_link }}"></div>
              <div class="col-md-6"><label class="form-label">Skills</label><input type="text" name="skills" class="form-control" value="{{ $f->skills }}"></div>
              <div class="col-12"><label class="form-label">Bank Details</label><input type="text" name="bank_details" class="form-control" value="{{ $f->bank_details }}" placeholder="Account No, IFSC, Bank Name"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Project Payment & Edit Modals -->
  @foreach($assignments as $a)
    @php $rem = max(0, (float) $a->agreed_amount - (float) $a->paid_amount); @endphp
    <div class="modal fade" id="payAssignmentModal{{ $a->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.payments.store', $a->id) }}">
            @csrf
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-currency-rupee text-success me-1"></i>Record Payment — {{ $a->project_code }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-12"><div class="p-2 rounded bg-light fs-12 d-flex justify-content-between"><span>Agreed: <strong>₹{{ number_format((float) $a->agreed_amount, 0) }}</strong></span><span>Paid: <strong class="text-success">₹{{ number_format((float) $a->paid_amount, 0) }}</strong></span><span>Due: <strong class="text-danger">₹{{ number_format($rem, 0) }}</strong></span></div></div>
              <div class="col-md-6"><label class="form-label required">Amount (₹)</label><input type="number" step="0.01" min="1" name="amount" class="form-control" value="{{ $rem > 0 ? $rem : '' }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Method</label><select name="payment_method" class="form-select" required><option>UPI</option><option selected>Bank Transfer</option><option>Cash</option><option>Other</option></select></div>
              <div class="col-md-6"><label class="form-label">Transaction Ref / UTR</label><input type="text" name="transaction_ref" class="form-control"></div>
              <div class="col-12"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="editAssignmentModal{{ $a->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.assignments.update', $a->id) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Freelance Project — {{ $a->project_code }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-md-4"><label class="form-label required">Project Code</label><input type="text" name="project_code" class="form-control" value="{{ $a->project_code }}" required></div>
              <div class="col-md-8"><label class="form-label required">Project Name</label><input type="text" name="project_name" class="form-control" value="{{ $a->project_name }}" required></div>
              <div class="col-md-12"><label class="form-label">Client Name</label><input type="text" name="client_name" class="form-control" value="{{ $a->client_name }}"></div>
              @include('freelancers.partials.drive-links-input', [
                'links' => !empty($a->drive_links) ? json_decode($a->drive_links, true) : [],
                'singleLink' => $a->drive_link ?? null,
              ])
              <div class="col-md-6"><label class="form-label">Role / Deliverable</label><input type="text" name="role_title" class="form-control" value="{{ $a->role_title }}"></div>
              <div class="col-md-6">
                <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills payment)</span></label>
                <select name="freelancer_category_id" class="form-select frl-cat-select">
                  <option value="">No category</option>
                  @foreach($categories->whereIn('category_type', ['Both', 'Project']) as $cat)
                    <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}" data-paytype="{{ $cat->payment_type }}" @selected($a->freelancer_category_id == $cat->id)>{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3"><label class="form-label required">Payment Type</label><select name="payment_type" class="form-select frl-cat-paytype" required>@foreach(['Fixed','Hourly','Milestone'] as $pt)<option @selected($a->payment_type === $pt)>{{ $pt }}</option>@endforeach</select></div>
              <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="{{ $a->qty ?? 1 }}" required></div>
              <div class="col-md-3"><label class="form-label required">Agreed Amount (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" value="{{ $a->agreed_amount }}" required></div>
              <div class="col-md-4"><label class="form-label required">Work Status</label><select name="work_status" class="form-select" required>@foreach(['Assigned','In Progress','In Review','Completed','On Hold'] as $ws)<option @selected($a->work_status === $ws)>{{ $ws }}</option>@endforeach</select></div>
              <div class="col-md-6"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="{{ $a->due_date }}"></div>
              <div class="col-12"><label class="form-label">Scope / Notes</label><textarea name="scope_notes" class="form-control" rows="2">{{ $a->scope_notes }}</textarea></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">Update Project</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Task Payment & Edit Modals -->
  @foreach($tasks as $t)
    @php $remT = max(0, (float) $t->agreed_amount - (float) $t->paid_amount); @endphp
    <div class="modal fade" id="payTaskModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.tasks.payments.store', $t->id) }}">
            @csrf
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-currency-rupee text-success me-1"></i>Record Task Payment — {{ $t->task_code }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-12"><div class="p-2 rounded bg-light fs-12 d-flex justify-content-between"><span>Agreed: <strong>₹{{ number_format((float) $t->agreed_amount, 0) }}</strong></span><span>Paid: <strong class="text-success">₹{{ number_format((float) $t->paid_amount, 0) }}</strong></span><span>Due: <strong class="text-danger">₹{{ number_format($remT, 0) }}</strong></span></div></div>
              <div class="col-md-6"><label class="form-label required">Amount (₹)</label><input type="number" step="0.01" min="1" name="amount" class="form-control" value="{{ $remT > 0 ? $remT : '' }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Method</label><select name="payment_method" class="form-select" required><option>UPI</option><option selected>Bank Transfer</option><option>Cash</option><option>Other</option></select></div>
              <div class="col-md-6"><label class="form-label">Transaction Ref / UTR</label><input type="text" name="transaction_ref" class="form-control"></div>
              <div class="col-12"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-success">Record Payment</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="editTaskModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.tasks.update', $t->id) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Freelance Task — {{ $t->task_code }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-md-4"><label class="form-label required">Task Code</label><input type="text" name="task_code" class="form-control" value="{{ $t->task_code }}" required></div>
              <div class="col-md-8"><label class="form-label required">Task Title</label><input type="text" name="task_title" class="form-control" value="{{ $t->task_title }}" required></div>
              <div class="col-md-6">
                <label class="form-label">Freelance Project (Optional)</label>
                <select name="freelancer_project_id" class="form-select">
                  <option value="">Standalone Task</option>
                  @foreach($assignments as $ap)
                    <option value="{{ $ap->id }}" @selected($t->freelancer_project_id == $ap->id)>{{ $ap->project_code }} — {{ $ap->project_name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills payment)</span></label>
                <select name="freelancer_category_id" class="form-select frl-cat-select">
                  <option value="">No category</option>
                  @foreach($categories->whereIn('category_type', ['Both', 'Task']) as $cat)
                    <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}" @selected($t->freelancer_category_id == $cat->id)>{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3"><label class="form-label required">Priority</label><select name="priority" class="form-select" required>@foreach(['Low','Medium','High','Critical'] as $pr)<option @selected($t->priority === $pr)>{{ $pr }}</option>@endforeach</select></div>
              <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="{{ $t->qty ?? 1 }}" required></div>
              <div class="col-md-3"><label class="form-label required">Task Payment (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" value="{{ $t->agreed_amount }}" required></div>
              <div class="col-md-4"><label class="form-label required">Work Status</label><select name="work_status" class="form-select" required>@foreach(['Assigned','In Progress','In Review','Completed','On Hold'] as $ws)<option @selected($t->work_status === $ws)>{{ $ws }}</option>@endforeach</select></div>
              <div class="col-md-6"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control" value="{{ $t->due_date }}"></div>
              <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2">{{ $t->description }}</textarea></div>
              @include('freelancers.partials.drive-links-input', [
                'links' => !empty($t->drive_links) ? json_decode($t->drive_links, true) : [],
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

  <!-- Register Freelancer Modal -->
  <div class="modal fade" id="addFreelancerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-1"></i>Register New Freelancer (Separate from Employees)</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Freelancer Code</label><input type="text" name="freelancer_code" class="form-control" value="{{ $nextCode }}" required></div>
            <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" placeholder="e.g. Rahul" required></div>
            <div class="col-md-4"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" placeholder="e.g. Sharma"></div>
            <div class="col-md-6"><label class="form-label required">Login Email</label><input type="email" name="email" class="form-control" placeholder="freelancer@example.com" required></div>
            <div class="col-md-6"><label class="form-label">Login Password <span class="text-muted fs-11">(Default: password)</span></label><input type="password" name="password" class="form-control" placeholder="Min 6 characters"></div>
            <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" placeholder="+91..."></div>
            <div class="col-md-4"><label class="form-label">Specialization</label><input type="text" name="specialization" class="form-control" placeholder="e.g. Video Editor, UI/UX"></div>
            <div class="col-md-4"><label class="form-label">Joined Date</label><input type="date" name="joined_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
            <div class="col-md-4"><label class="form-label">Default Rate (₹)</label><input type="number" step="0.01" name="default_rate" class="form-control" value="0"></div>
            <div class="col-md-4"><label class="form-label">Rate Type</label><select name="rate_type" class="form-select"><option selected>Fixed</option><option>Hourly</option><option>Per Project</option></select></div>
            <div class="col-md-4"><label class="form-label">UPI ID</label><input type="text" name="upi_id" class="form-control" placeholder="name@upi"></div>
            <div class="col-md-6"><label class="form-label">Portfolio / Drive Link</label><input type="url" name="portfolio_link" class="form-control" placeholder="https://..."></div>
            <div class="col-md-6"><label class="form-label">Skills</label><input type="text" name="skills" class="form-control" placeholder="Premiere Pro, Figma, Laravel..."></div>
            <div class="col-12"><label class="form-label">Bank Details</label><input type="text" name="bank_details" class="form-control" placeholder="Account No, IFSC, Bank Name"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Register Freelancer</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Assign Freelance Project Modal -->
  <div class="modal fade" id="assignProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.assign') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-kanban text-primary me-1"></i>Assign New Freelance Project</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Freelance Project Code</label><input type="text" name="project_code" class="form-control" value="{{ $nextProjectCode }}" required></div>
            <div class="col-md-8"><label class="form-label required">Freelance Project Name</label><input type="text" name="project_name" class="form-control" placeholder="e.g. Brand Reel Campaign" required></div>
            <div class="col-md-6">
              <label class="form-label required">Assign To Freelancer</label>
              <select name="freelancer_id" class="form-select" required>
                <option value="">Choose freelancer...</option>
                @foreach($freelancers as $f)
                  <option value="{{ $f->id }}">{{ $f->freelancer_code }} — {{ trim($f->first_name . ' ' . ($f->last_name ?? '')) }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6"><label class="form-label">Client Name</label><input type="text" name="client_name" class="form-control" placeholder="Optional client name"></div>
            <div class="col-md-6">
              <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills payment)</span></label>
              <select name="freelancer_category_id" class="form-select frl-cat-select">
                <option value="">No category</option>
                @foreach($categories->where('is_active', true)->whereIn('category_type', ['Both', 'Project']) as $cat)
                  <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}" data-paytype="{{ $cat->payment_type }}">{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">Role / Deliverable</label><input type="text" name="role_title" class="form-control" placeholder="e.g. Reel Editing / Website Frontend"></div>
            <div class="col-md-3"><label class="form-label required">Payment Type</label><select name="payment_type" class="form-select frl-cat-paytype" required><option selected>Fixed</option><option>Hourly</option><option>Milestone</option></select></div>
            <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="1" required></div>
            <div class="col-md-3"><label class="form-label required">Agreed Payment (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" placeholder="5000" required></div>
            <div class="col-md-6"><label class="form-label">Assign Date</label><input type="date" name="assigned_date" class="form-control" value="{{ date('Y-m-d') }}"></div>
            <div class="col-md-6"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
            @include('freelancers.partials.drive-links-input')
            <div class="col-12"><label class="form-label">Scope / Instructions</label><textarea name="scope_notes" class="form-control" rows="2" placeholder="Deliverables and payment milestones..."></textarea></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Assign Freelance Project</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Assign Freelance Task Modal (Task Basis) -->
  <div class="modal fade" id="assignTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.tasks.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-check2-square text-primary me-1"></i>Assign Task (Task Basis)</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Task Code</label><input type="text" name="task_code" class="form-control" value="{{ $nextTaskCode }}" required></div>
            <div class="col-md-8"><label class="form-label required">Task Title</label><input type="text" name="task_title" class="form-control" placeholder="e.g. Edit 3 Instagram Reels" required></div>
            <div class="col-md-6">
              <label class="form-label required">Assign To Freelancer</label>
              <select name="freelancer_id" class="form-select" required>
                <option value="">Choose freelancer...</option>
                @foreach($freelancers as $f)
                  <option value="{{ $f->id }}">{{ $f->freelancer_code }} — {{ trim($f->first_name . ' ' . ($f->last_name ?? '')) }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Freelance Project (Optional)</label>
              <select name="freelancer_project_id" class="form-select">
                <option value="">Standalone Task</option>
                @foreach($assignments as $ap)
                  <option value="{{ $ap->id }}">{{ $ap->project_code }} — {{ $ap->project_name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills payment)</span></label>
              <select name="freelancer_category_id" class="form-select frl-cat-select">
                <option value="">No category</option>
                @foreach($categories->where('is_active', true)->whereIn('category_type', ['Both', 'Task']) as $cat)
                  <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}">{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3"><label class="form-label required">Priority</label><select name="priority" class="form-select" required><option>Low</option><option selected>Medium</option><option>High</option><option>Critical</option></select></div>
            <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="1" required></div>
            <div class="col-md-3"><label class="form-label required">Task Payment (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" placeholder="1500" required></div>
            <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
            <div class="col-12"><label class="form-label">Task Instructions</label><textarea name="description" class="form-control" rows="2" placeholder="Deliverables for this task..."></textarea></div>
            @include('freelancers.partials.drive-links-input')
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Assign Task</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Add Category Modal -->
  <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.categories.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-tags text-primary me-1"></i>Add Freelance Category</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-12"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control" placeholder="e.g. Reel Editing, Logo Design, Landing Page" required></div>
            <div class="col-md-6"><label class="form-label required">Applies To</label><select name="category_type" class="form-select" required><option value="Both" selected>Both (Project &amp; Task)</option><option value="Project">Project Only</option><option value="Task">Task Only</option></select></div>
            <div class="col-md-6"><label class="form-label required">Default Payment (₹)</label><input type="number" step="0.01" min="0" name="default_payment" class="form-control" placeholder="1500" required></div>
            <div class="col-md-6"><label class="form-label required">Payment Type</label><select name="payment_type" class="form-select" required><option selected>Fixed</option><option>Hourly</option><option>Milestone</option></select></div>
            <div class="col-md-6"><label class="form-label">Badge Color</label><input type="color" name="color" class="form-control form-control-color w-100" value="#2563EB"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Category</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Edit Category Modals -->
  @foreach($categories as $cat)
    <div class="modal fade" id="editCategoryModal{{ $cat->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.categories.update', $cat->id) }}">
            @csrf @method('PUT')
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-1"></i>Edit Category — {{ $cat->name }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-12"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control" value="{{ $cat->name }}" required></div>
              <div class="col-md-6"><label class="form-label required">Applies To</label><select name="category_type" class="form-select" required>@foreach(['Both','Project','Task'] as $ct)<option value="{{ $ct }}" @selected($cat->category_type === $ct)>{{ $ct }}</option>@endforeach</select></div>
              <div class="col-md-6"><label class="form-label required">Default Payment (₹)</label><input type="number" step="0.01" min="0" name="default_payment" class="form-control" value="{{ $cat->default_payment }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Type</label><select name="payment_type" class="form-select" required>@foreach(['Fixed','Hourly','Milestone'] as $pt)<option @selected($cat->payment_type === $pt)>{{ $pt }}</option>@endforeach</select></div>
              <div class="col-md-6"><label class="form-label">Badge Color</label><input type="color" name="color" class="form-control form-control-color w-100" value="{{ $cat->color ?? '#2563EB' }}"></div>
              <div class="col-12">
                <div class="form-check form-switch">
                  <input class="form-check-input" type="checkbox" name="is_active" value="1" id="catActive{{ $cat->id }}" @checked($cat->is_active)>
                  <label class="form-check-label" for="catActive{{ $cat->id }}">Active</label>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">Update Category</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach
@endsection

@push('scripts')
<script>
  (function () {
    function formatAmount(val) {
      const n = Number(val);
      if (isNaN(n)) return '';
      return Number.isInteger(n) ? String(n) : n.toFixed(2);
    }

    document.addEventListener('change', function (e) {
      if (e.target.matches('.frl-cat-select')) {
        const opt = e.target.options[e.target.selectedIndex];
        const payment = opt?.dataset.payment;
        const paytype = opt?.dataset.paytype;
        const form = e.target.closest('form');
        if (!form) return;
        const amtInput = form.querySelector('.frl-cat-payment');
        const qtyInput = form.querySelector('.frl-cat-qty');
        const typeSelect = form.querySelector('.frl-cat-paytype');
        const qty = Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);

        if (amtInput && payment !== undefined && payment !== '') {
          const unitRate = parseFloat(payment) || 0;
          amtInput.dataset.unitRate = String(unitRate);
          amtInput.value = formatAmount(unitRate * qty);
        }
        if (typeSelect && paytype) {
          typeSelect.value = paytype;
        }
      }
    });

    document.addEventListener('input', function (e) {
      if (e.target.matches('.frl-cat-qty')) {
        const form = e.target.closest('form');
        if (!form) return;
        const amtInput = form.querySelector('.frl-cat-payment');
        const catSelect = form.querySelector('.frl-cat-select');
        const qty = Math.max(1, parseInt(e.target.value || '1', 10) || 1);
        let unitRate = parseFloat(amtInput?.dataset.unitRate || '');

        if (isNaN(unitRate) && catSelect) {
          const opt = catSelect.options[catSelect.selectedIndex];
          if (opt && opt.dataset.payment) {
            unitRate = parseFloat(opt.dataset.payment);
          }
        }
        if (amtInput && !isNaN(unitRate)) {
          amtInput.dataset.unitRate = String(unitRate);
          amtInput.value = formatAmount(unitRate * qty);
        }
      }
    });
    const frlStatsMap = @json($freelancerStats ?? ['all' => $stats]);
    const fmtInr = n => '₹' + Math.round(Number(n || 0)).toLocaleString('en-IN');

    function renderFrlKpis(s) {
      if (!s) return;
      const pt = document.getElementById('frlKpiProjectsTasks');
      const ptm = document.getElementById('frlKpiProjectsTasksMeta');
      const ag = document.getElementById('frlKpiAgreed');
      const pm = document.getElementById('frlKpiPaidMeta');
      const pn = document.getElementById('frlKpiPending');
      if (pt) pt.textContent = `${s.assigned_projects} / ${s.assigned_tasks}`;
      if (ptm) ptm.textContent = `${s.assigned_projects} Project(s) • ${s.assigned_tasks} Task(s)`;
      if (ag) ag.textContent = fmtInr(s.total_agreed);
      const pct = s.total_agreed > 0 ? Math.min(100, Math.round((s.total_paid / s.total_agreed) * 100)) : 0;
      if (pm) pm.textContent = `Paid: ${fmtInr(s.total_paid)} (${pct}%)`;
      if (pn) pn.textContent = fmtInr(s.total_pending);
    }

    function applyFrlTabFilter(sectionEl, filter, options = {}) {
      if (!sectionEl) return;
      const frlSelect = sectionEl.querySelector('.frl-freelancer-filter');
      const dateFieldEl = sectionEl.querySelector('.frl-date-field');
      const dateFromEl = sectionEl.querySelector('.frl-date-from');
      const dateToEl = sectionEl.querySelector('.frl-date-to');
      const resetBtn = sectionEl.querySelector('.frl-freelancer-reset');
      const freelancerId = frlSelect ? frlSelect.value : '';
      const dateFieldVal = dateFieldEl ? dateFieldEl.value : 'assigned';
      const dateFromVal = dateFromEl ? dateFromEl.value : '';
      const dateToVal = dateToEl ? dateToEl.value : '';
      const hasDateFilter = Boolean(dateFromVal || dateToVal);
      const rows = sectionEl.querySelectorAll('tbody tr.frl-filter-row');
      const emptyRow = sectionEl.querySelector('tbody tr.frl-empty-filter-row');
      let visibleIndex = 0;
      let activeCount = 0;
      let completedCount = 0;
      let scopedTotal = 0;
      let scopedAgreed = 0;
      let scopedPaid = 0;
      let scopedPending = 0;
      let visAgreed = 0;
      let visPaid = 0;
      let visDue = 0;

      rows.forEach(row => {
        const matchesFreelancer = !freelancerId || row.dataset.freelancerId === freelancerId;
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
        const group = row.dataset.statusGroup;
        const agreed = parseFloat(row.dataset.agreed || '0') || 0;
        const paid = parseFloat(row.dataset.paid || '0') || 0;
        const due = parseFloat(row.dataset.due || '0') || 0;

        if (matchesFreelancer && matchesDate) {
          scopedTotal++;
          scopedAgreed += agreed;
          scopedPaid += paid;
          if (group === 'completed') {
            completedCount++;
            scopedPending += due;
          } else activeCount++;
        }

        const show = matchesFreelancer && matchesDate && (filter === 'all' || group === filter);
        row.style.display = show ? '' : 'none';
        if (show) {
          visibleIndex++;
          const numCell = row.querySelector('.frl-row-num');
          if (numCell) numCell.textContent = String(visibleIndex);
          visAgreed += agreed;
          visPaid += paid;
          visDue += due;
        }
      });

      if (emptyRow) {
        emptyRow.style.display = visibleIndex === 0 ? '' : 'none';
      }

      const activeBadge = sectionEl.querySelector('.frl-tab-count[data-count-for="active"]');
      const completedBadge = sectionEl.querySelector('.frl-tab-count[data-count-for="completed"]');
      const allBadge = sectionEl.querySelector('.frl-tab-count[data-count-for="all"]');
      if (activeBadge) activeBadge.textContent = String(activeCount);
      if (completedBadge) completedBadge.textContent = String(completedCount);
      if (allBadge) allBadge.textContent = String(scopedTotal);

      const sumEl = sectionEl.querySelector('#frlVisibleSummary');
      if (sumEl) {
        const agEl = sumEl.querySelector('.frl-vis-agreed');
        const pdEl = sumEl.querySelector('.frl-vis-paid');
        const duEl = sumEl.querySelector('.frl-vis-due');
        if (agEl) agEl.textContent = fmtInr(visAgreed);
        if (pdEl) pdEl.textContent = fmtInr(visPaid);
        if (duEl) duEl.textContent = fmtInr(visDue);
      }

      if (resetBtn) {
        resetBtn.classList.toggle('d-none', !freelancerId && !hasDateFilter);
      }

      if (frlSelect) {
        if (hasDateFilter) {
          renderFrlKpis({
            assigned_projects: 0,
            assigned_tasks: scopedTotal,
            total_agreed: scopedAgreed,
            total_paid: scopedPaid,
            total_pending: scopedPending,
          });
        } else {
          const statsKey = freelancerId || 'all';
          renderFrlKpis(frlStatsMap[statsKey] || frlStatsMap['all']);
        }
        if (options.syncUrl) {
          const url = new URL(window.location.href);
          if (freelancerId) url.searchParams.set('freelancer_id', freelancerId);
          else url.searchParams.delete('freelancer_id');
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
      }

      sectionEl.querySelectorAll('.frl-status-tab').forEach(btn => {
        const isActive = btn.dataset.filter === filter;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#2563EB' : 'transparent';
        btn.style.color = isActive ? '#fff' : '#475569';
        btn.style.boxShadow = isActive ? '0 2px 8px rgba(37, 99, 235, 0.25)' : 'none';
      });
    }

    document.querySelectorAll('.frl-tab-section').forEach(sec => {
      applyFrlTabFilter(sec, 'active');
    });

    document.addEventListener('change', function (e) {
      if (e.target.matches('.frl-freelancer-filter, .frl-date-field, .frl-date-from, .frl-date-to')) {
        const sectionEl = e.target.closest('.frl-tab-section');
        const activeBtn = sectionEl?.querySelector('.frl-status-tab.active');
        const nextTab = (e.target.matches('.frl-date-field') && e.target.value === 'completed'
          && (sectionEl?.querySelector('.frl-date-from')?.value || sectionEl?.querySelector('.frl-date-to')?.value))
          ? 'completed'
          : (activeBtn?.dataset.filter || 'active');
        applyFrlTabFilter(sectionEl, nextTab, { syncUrl: true });
      }
    });

    document.addEventListener('click', function (e) {
      const resetBtn = e.target.closest('.frl-freelancer-reset');
      if (resetBtn) {
        const sectionEl = resetBtn.closest('.frl-tab-section');
        const frlSelect = sectionEl?.querySelector('.frl-freelancer-filter');
        const dateFieldEl = sectionEl?.querySelector('.frl-date-field');
        const dateFromEl = sectionEl?.querySelector('.frl-date-from');
        const dateToEl = sectionEl?.querySelector('.frl-date-to');
        if (frlSelect) frlSelect.value = '';
        if (dateFieldEl) dateFieldEl.value = 'assigned';
        if (dateFromEl) dateFromEl.value = '';
        if (dateToEl) dateToEl.value = '';
        const activeBtn = sectionEl?.querySelector('.frl-status-tab.active');
        applyFrlTabFilter(sectionEl, activeBtn?.dataset.filter || 'active', { syncUrl: true });
        return;
      }

      const tabBtn = e.target.closest('.frl-status-tab');
      if (tabBtn) {
        const sectionEl = tabBtn.closest('.frl-tab-section');
        applyFrlTabFilter(sectionEl, tabBtn.dataset.filter || 'active');
        return;
      }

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
    document.addEventListener('erp:ajax-deleted', function (e) {
      const s = e.detail?.stats;
      if (s) frlStatsMap['all'] = s;
      const deletedFid = e.detail?.deleted_freelancer_id;
      const fs = e.detail?.freelancer_stats;
      if (deletedFid && fs) frlStatsMap[String(deletedFid)] = fs;
      if (s) renderFrlKpis(s);
      document.querySelectorAll('.frl-tab-section').forEach(sec => {
        const activeBtn = sec.querySelector('.frl-status-tab.active');
        applyFrlTabFilter(sec, activeBtn?.dataset.filter || 'active');
      });
    });
  })();
</script>
@endpush
