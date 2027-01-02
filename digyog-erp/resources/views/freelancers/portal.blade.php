@extends('layouts.app')
@section('title', 'My Freelance Portal')
@section('subtitle', $freelancer ? (trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? '')) . ' (' . $freelancer->freelancer_code . ') • Projects, tasks & payout ledger.') : 'View your assigned freelance work and payment history.')

@section('actions')
  @if($freelancer)
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createPortalTaskModal">
      <i class="bi bi-plus-lg me-1"></i>Create Task
    </button>
  @endif
@endsection

@section('content')
  @php
    $paidPct = $stats['total_agreed'] > 0 ? min(100, round(($stats['total_paid'] / $stats['total_agreed']) * 100)) : 0;
  @endphp

  <style>
    .frl-portal-banner {
      border-radius: 14px;
      overflow: hidden;
      border: 1px solid rgba(15, 23, 42, 0.08);
    }
    .frl-portal-accent {
      height: 6px;
      background: linear-gradient(90deg, #2563EB, #7C3AED, #0891B2);
    }
    .frl-seg-pills {
      background: rgba(15, 23, 42, 0.05);
      padding: 4px;
      border-radius: 10px;
      display: inline-flex;
      flex-wrap: wrap;
      gap: 4px;
    }
    .frl-seg-pills .nav-link {
      border-radius: 8px;
      padding: 7px 14px;
      font-size: 13px;
      font-weight: 600;
      color: #475569;
    }
    .frl-seg-pills .nav-link.active {
      background: #2563EB;
      color: #fff;
      box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25);
    }
    .frl-info-box {
      background: rgba(15, 23, 42, 0.03);
      border: 1px solid rgba(15, 23, 42, 0.06);
      border-radius: 10px;
      padding: 12px 14px;
    }
  </style>

  @if($freelancer)
    @php $fFullName = trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? '')); @endphp
    <!-- Welcome & Payout Overview Banner -->
    <div class="card border-0 shadow-sm mb-4 frl-portal-banner">
      <div class="frl-portal-accent"></div>
      <div class="card-body p-4">
        <div class="row g-4 align-items-center">
          <div class="col-lg-7">
            <div class="d-flex align-items-start gap-3">
              <div class="position-relative flex-shrink-0">
                <div class="avatar rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm"
                     style="width:62px;height:62px;font-size:20px;background:{{ $freelancer->avatar_color ?? '#2563EB' }};">
                  {{ strtoupper(substr($freelancer->first_name, 0, 1) . substr($freelancer->last_name ?: $freelancer->first_name, 0, 1)) }}
                </div>
                <span style="position:absolute;bottom:2px;right:2px;width:13px;height:13px;border-radius:50%;border:2px solid #fff;background:#16A34A;"></span>
              </div>
              <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                  <h4 class="fw-bold mb-0">Welcome, {{ $fFullName }}</h4>
                  <span class="code-pill">{{ $freelancer->freelancer_code }}</span>
                </div>
                <div class="fs-13 text-muted mb-2">
                  <i class="bi bi-envelope me-1"></i>{{ $freelancer->email }}
                  @if($freelancer->phone) • <i class="bi bi-telephone ms-1 me-1"></i>{{ $freelancer->phone }} @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                  @if($freelancer->specialization)
                    <span class="badge-soft badge-soft-primary"><i class="bi bi-briefcase me-1"></i>{{ $freelancer->specialization }}</span>
                  @endif
                  <span class="badge-soft badge-soft-info">Default Rate: ₹{{ number_format((float) $freelancer->default_rate, 0) }} / {{ $freelancer->rate_type }}</span>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="frl-info-box d-flex flex-column gap-2 fs-12">
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted fw-600"><i class="bi bi-credit-card me-1"></i>Payout Account</span>
                @if($freelancer->upi_id)
                  <span class="badge-soft badge-soft-success">UPI: {{ $freelancer->upi_id }}</span>
                @endif
              </div>
              @if($freelancer->bank_details)
                <div><strong>Bank:</strong> <span class="text-muted">{{ $freelancer->bank_details }}</span></div>
              @elseif(!$freelancer->upi_id)
                <div class="text-muted">Contact Admin to update UPI / Bank details.</div>
              @endif
              <div class="pt-1 border-top">
                <div class="d-flex justify-content-between fs-11 mb-1">
                  <span class="text-muted fw-600">Overall Settlement</span>
                  <strong class="text-primary">{{ $paidPct }}%</strong>
                </div>
                <div class="progress" style="height:6px;">
                  <div class="progress-bar bg-success" style="width:{{ $paidPct }}%"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif

  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Projects &amp; Tasks</div><div class="kpi-value" id="portalKpiCount">{{ $stats['total_projects'] }} / {{ $stats['total_tasks'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-kanban"></i></div></div>
        <div class="kpi-meta" id="portalKpiCountMeta">{{ $stats['active_work'] }} Active • {{ $stats['completed_work'] }} Completed</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Agreed (₹)</div><div class="kpi-value tabular-nums" id="portalKpiAgreed">₹{{ number_format($stats['total_agreed'], 0) }}</div></div><div class="kpi-icon info"><i class="bi bi-briefcase"></i></div></div>
        <div class="kpi-meta" id="portalKpiAgreedMeta">Paid {{ $paidPct }}% of total contract</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Received (₹)</div><div class="kpi-value text-success tabular-nums" id="portalKpiPaid">₹{{ number_format($stats['total_paid'], 0) }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle"></i></div></div>
        <div class="kpi-meta">{{ $payments->count() }} payout(s) received</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Pending Balance (₹)</div><div class="kpi-value text-danger tabular-nums" id="portalKpiPending">₹{{ number_format($stats['total_pending'], 0) }}</div></div><div class="kpi-icon danger"><i class="bi bi-wallet2"></i></div></div>
        <div class="kpi-meta">Completed work receivable</div>
      </div>
    </div>
  </div>

  @php
    $portalCategories = $assignments->pluck('category_name')
      ->merge($tasks->pluck('category_name'))
      ->filter()
      ->unique()
      ->sort()
      ->values();
    $portalAllCount = $assignments->count() + $tasks->count();
    $portalActiveCount = $assignments->where('work_status', '!=', 'Completed')->count() + $tasks->where('work_status', '!=', 'Completed')->count();
    $portalCompletedCount = $assignments->where('work_status', 'Completed')->count() + $tasks->where('work_status', 'Completed')->count();
  @endphp

  <!-- Portal Filter Toolbar -->
  @if($portalAllCount > 0)
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" id="portalFilterBar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="nav frl-seg-pills" role="tablist">
          <button type="button" class="nav-link btn btn-sm border-0 active portal-status-tab" data-filter="active">
            Active <span class="badge rounded-pill bg-white text-primary ms-1 portal-tab-count" data-count-for="active">{{ $portalActiveCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 portal-status-tab" data-filter="completed">
            Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 portal-tab-count" data-count-for="completed">{{ $portalCompletedCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 portal-status-tab" data-filter="all">
            All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 portal-tab-count" data-count-for="all">{{ $portalAllCount }}</span>
          </button>
        </div>

        <div class="input-group input-group-sm" style="width:auto;min-width:165px;">
          <span class="input-group-text bg-white"><i class="bi bi-cash-coin text-success"></i></span>
          <select class="form-select form-select-sm" id="portalPayFilter" aria-label="Filter by Payment Status">
            <option value="">All Pay Status</option>
            <option value="Pending">Pending</option>
            <option value="Partial">Partial</option>
            <option value="Paid">Paid</option>
          </select>
        </div>

        @if($portalCategories->isNotEmpty())
          <div class="input-group input-group-sm" style="width:auto;min-width:175px;">
            <span class="input-group-text bg-white"><i class="bi bi-funnel text-primary"></i></span>
            <select class="form-select form-select-sm" id="portalCatFilter" aria-label="Filter by Category">
              <option value="">All Categories</option>
              @foreach($portalCategories as $catName)
                <option value="{{ $catName }}">{{ $catName }}</option>
              @endforeach
            </select>
          </div>
        @endif

        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="portalFilterReset">
          <i class="bi bi-x-lg me-1"></i>Reset
        </button>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2 fs-12 tabular-nums" id="portalVisibleSummary">
        <span class="badge-soft badge-soft-primary">Agreed: <strong class="ms-1 portal-vis-agreed">₹{{ number_format($stats['total_agreed'], 0) }}</strong></span>
        <span class="badge-soft badge-soft-success">Paid: <strong class="ms-1 portal-vis-paid">₹{{ number_format($stats['total_paid'], 0) }}</strong></span>
        <span class="badge-soft badge-soft-danger">Due: <strong class="ms-1 portal-vis-due">₹{{ number_format(max(0, $stats['total_agreed'] - $stats['total_paid']), 0) }}</strong></span>
      </div>
    </div>
  @endif

  <!-- Section 1: My Assigned Projects -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h6 class="fw-bold mb-0"><i class="bi bi-kanban text-primary me-2"></i>My Assigned Projects (Project Basis)</h6>
      <div class="d-flex flex-wrap align-items-center gap-2 fs-11 tabular-nums">
        <span class="badge-soft badge-soft-primary" id="portalProjCountBadge">{{ $assignments->count() }} Project(s)</span>
        <span class="text-muted fw-600" id="portalProjSumMeta"></span>
      </div>
    </div>
    <div class="table-responsive">
          <table class="table table-erp mb-0" id="portalProjectsTable">
            <thead>
              <tr>
                <th>Project</th>
                <th>Role &amp; Scope</th>
                <th>Due Date</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
                <th class="text-end">Details</th>
              </tr>
            </thead>
            <tbody>
              @forelse($assignments as $a)
                @php
                  $agreed = (float) $a->agreed_amount;
                  $paid = (float) $a->paid_amount;
                  $dueAmt = max(0, $agreed - $paid);
                  $pct = $agreed > 0 ? min(100, round(($paid / $agreed) * 100)) : 0;
                  $payTone = match($a->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
                  $wsStyle = match($a->work_status) {
                    'Completed' => 'background-color:rgba(22,163,74,0.12);color:#15803D;border-color:#86EFAC;',
                    'In Progress' => 'background-color:rgba(37,99,235,0.12);color:#1D4ED8;border-color:#93C5FD;',
                    'In Review' => 'background-color:rgba(217,119,6,0.14);color:#B45309;border-color:#FCD34D;',
                    'On Hold' => 'background-color:rgba(220,38,38,0.10);color:#B91C1C;border-color:#FCA5A5;',
                    default => 'background-color:rgba(100,116,139,0.12);color:#334155;border-color:#CBD5E1;',
                  };
                @endphp
                @php $projStatusGroup = $a->work_status === 'Completed' ? 'completed' : 'active'; @endphp
                <tr class="portal-filter-row"
                    data-item-type="project"
                    data-status-group="{{ $projStatusGroup }}"
                    data-pay-status="{{ $a->payment_status }}"
                    data-category="{{ $a->category_name ?? '' }}"
                    data-agreed="{{ $agreed }}"
                    data-paid="{{ $paid }}"
                    data-due="{{ $dueAmt }}"
                    @if($projStatusGroup === 'completed') style="display:none;" @endif>
                  <td>
                    <div class="fw-600">{{ $a->project_name }}</div>
                    <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-2 mt-1">
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $a->project_code }}</span>
                      @if(!empty($a->category_name))
                        <span class="badge rounded-pill" style="background:{{ $a->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $a->category_name }}</span>
                      @endif
                      @include('freelancers.partials.drive-links-badges', ['item' => $a])
                    </div>
                  </td>
                  <td>
                    <div class="fw-600 fs-13">{{ $a->role_title ?: 'Freelance Deliverable' }}</div>
                    @if($a->scope_notes)<div class="fs-11 text-muted">{{ $a->scope_notes }}</div>@endif
                  </td>
                  <td class="tabular-nums fs-12">{{ $a->due_date ? \Carbon\Carbon::parse($a->due_date)->format('d-m-Y') : '—' }}</td>
                  <td style="min-width:185px;">
                    <div class="d-flex justify-content-between fs-11 tabular-nums mb-1">
                      <span class="fw-600">₹{{ number_format($agreed, 0) }}</span>
                      <span class="text-success">Paid: ₹{{ number_format($paid, 0) }}</span>
                      @if($dueAmt > 0)<span class="text-danger">Due: ₹{{ number_format($dueAmt, 0) }}</span>@endif
                    </div>
                    <div class="progress" style="height:5px;">
                      <div class="progress-bar {{ $dueAmt == 0 && $agreed > 0 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $pct }}%"></div>
                    </div>
                  </td>
                  <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $a->payment_status }}</span></td>
                  <td>
                    <form method="POST" action="{{ route('freelancer.portal.status', $a->id) }}" class="mb-0">
                      @csrf
                      <select name="work_status" class="form-select form-select-sm frl-status-select" style="min-width:130px;font-weight:700;{{ $wsStyle }}" onchange="this.form.submit()">
                        @foreach(['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'] as $ws)
                          <option value="{{ $ws }}" @selected($a->work_status === $ws)>{{ $ws }}</option>
                        @endforeach
                      </select>
                    </form>
                  </td>
                  <td class="text-end">
                    <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#portalProjModal{{ $a->id }}" title="View Details">
                      <i class="bi bi-eye"></i>
                    </button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No projects assigned to you yet.</td></tr>
              @endforelse
              <tr class="portal-empty-row" data-empty-for="project" style="display:none;">
                <td colspan="7" class="text-center text-muted py-4">No projects match the selected filter.</td>
              </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Section 2: My Assigned Tasks -->
  @php
    $portalTaskProjects = $tasks
      ->map(fn ($t) => !empty($t->freelancer_project_id) ? [
        'id' => (string) $t->freelancer_project_id,
        'label' => trim(($t->project_code ? $t->project_code . ' — ' : '') . ($t->project_name ?: 'Project #' . $t->freelancer_project_id)),
      ] : null)
      ->filter()
      ->unique('id')
      ->sortBy('label')
      ->values();
    $portalHasStandaloneTasks = $tasks->contains(fn ($t) => empty($t->freelancer_project_id));
  @endphp
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <h6 class="fw-bold mb-0"><i class="bi bi-check2-square text-primary me-2"></i>My Assigned Tasks (Task Basis)</h6>
        @if($tasks->isNotEmpty() && ($portalTaskProjects->isNotEmpty() || $portalHasStandaloneTasks))
          <div class="input-group input-group-sm" style="width:auto;min-width:190px;">
            <span class="input-group-text bg-white"><i class="bi bi-kanban text-primary"></i></span>
            <select class="form-select form-select-sm" id="portalTaskProjectFilter" aria-label="Filter Tasks by Project">
              <option value="">All Projects</option>
              @if($portalHasStandaloneTasks)
                <option value="standalone">Standalone Task</option>
              @endif
              @foreach($portalTaskProjects as $tp)
                <option value="{{ $tp['id'] }}">{{ $tp['label'] }}</option>
              @endforeach
            </select>
          </div>
        @endif
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 fs-11 tabular-nums">
        <span class="badge-soft badge-soft-primary" id="portalTaskCountBadge">{{ $tasks->count() }} Task(s)</span>
        <span class="text-muted fw-600" id="portalTaskSumMeta"></span>
        @if($freelancer)
          <button type="button" class="btn btn-sm btn-primary py-1 px-2 fs-12" data-bs-toggle="modal" data-bs-target="#createPortalTaskModal">
            <i class="bi bi-plus-lg me-1"></i>Create Task
          </button>
        @endif
      </div>
    </div>
    <div class="table-responsive">
          <table class="table table-erp mb-0" id="portalTasksTable">
            <thead>
              <tr>
                <th>Task</th>
                <th>Project</th>
                <th>Priority &amp; Due</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
                <th class="text-end">Details</th>
              </tr>
            </thead>
            <tbody>
              @forelse($tasks as $t)
                @php
                  $agreed = (float) $t->agreed_amount;
                  $paid = (float) $t->paid_amount;
                  $dueAmt = max(0, $agreed - $paid);
                  $pct = $agreed > 0 ? min(100, round(($paid / $agreed) * 100)) : 0;
                  $payTone = match($t->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
                  $wsStyle = match($t->work_status) {
                    'Completed' => 'background-color:rgba(22,163,74,0.12);color:#15803D;border-color:#86EFAC;',
                    'In Progress' => 'background-color:rgba(37,99,235,0.12);color:#1D4ED8;border-color:#93C5FD;',
                    'In Review' => 'background-color:rgba(217,119,6,0.14);color:#B45309;border-color:#FCD34D;',
                    'On Hold' => 'background-color:rgba(220,38,38,0.10);color:#B91C1C;border-color:#FCA5A5;',
                    default => 'background-color:rgba(100,116,139,0.12);color:#334155;border-color:#CBD5E1;',
                  };
                @endphp
                @php
                  $taskStatusGroup = $t->work_status === 'Completed' ? 'completed' : 'active';
                  $taskProjectKey = !empty($t->freelancer_project_id) ? (string) $t->freelancer_project_id : 'standalone';
                @endphp
                <tr class="portal-filter-row"
                    data-item-type="task"
                    data-status-group="{{ $taskStatusGroup }}"
                    data-project-key="{{ $taskProjectKey }}"
                    data-pay-status="{{ $t->payment_status }}"
                    data-category="{{ $t->category_name ?? '' }}"
                    data-agreed="{{ $agreed }}"
                    data-paid="{{ $paid }}"
                    data-due="{{ $dueAmt }}"
                    @if($taskStatusGroup === 'completed') style="display:none;" @endif>
                  <td>
                    <a href="{{ route('freelancer.portal.tasks.show', $t->id) }}" class="fw-600 text-body text-decoration-none d-inline-block">{{ $t->task_title }}</a>
                    @if(!empty($t->description))
                      <div class="fs-11 text-muted mt-1">{{ \Illuminate\Support\Str::limit($t->description, 75) }}</div>
                    @endif
                    <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-1">
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $t->task_code }}</span>
                      @if(!empty($t->category_name))
                        <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                      @endif
                      @if(($t->qty ?? 1) > 1)<span class="badge-soft badge-soft-secondary">Qty: {{ $t->qty }}</span>@endif
                      @include('freelancers.partials.drive-links-badges', ['item' => $t])
                    </div>
                  </td>
                  <td class="fs-12">{{ $t->project_name ?: 'Standalone Task' }}</td>
                  <td class="fs-12">
                    @php
                      $ptCreatedIst = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                      $ptAssignedLabel = (!empty($t->assigned_date) && $ptCreatedIst && $ptCreatedIst->toDateString() === \Carbon\Carbon::parse($t->assigned_date)->toDateString())
                        ? $ptCreatedIst->format('d-m-Y, h:i A')
                        : (!empty($t->assigned_date) ? \Carbon\Carbon::parse($t->assigned_date)->format('d-m-Y') : ($ptCreatedIst ? $ptCreatedIst->format('d-m-Y, h:i A') : null));
                      $ptCompletedRaw = $t->work_status === 'Completed' ? ($t->completed_at ?? $t->updated_at ?? null) : null;
                      $ptCompletedLabel = $ptCompletedRaw ? \Carbon\Carbon::parse($ptCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                    @endphp
                    <span class="badge-soft badge-soft-info">{{ $t->priority }}</span>
                    @if($t->due_date)
                      <div class="text-muted tabular-nums mt-1">Due: {{ \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') }}</div>
                    @endif
                    @if($ptAssignedLabel)
                      <div class="fs-11 text-muted tabular-nums {{ !$t->due_date ? 'mt-1' : '' }}">Assigned: {{ $ptAssignedLabel }}</div>
                    @endif
                    @if($ptCompletedLabel)
                      <div class="fs-11 text-success fw-600 tabular-nums">Completed: {{ $ptCompletedLabel }}</div>
                    @endif
                  </td>
                  <td style="min-width:185px;">
                    <div class="d-flex justify-content-between fs-11 tabular-nums mb-1">
                      <span class="fw-600">₹{{ number_format($agreed, 0) }}</span>
                      <span class="text-success">Paid: ₹{{ number_format($paid, 0) }}</span>
                      @if($dueAmt > 0)<span class="text-danger">Due: ₹{{ number_format($dueAmt, 0) }}</span>@endif
                    </div>
                    <div class="progress" style="height:5px;">
                      <div class="progress-bar {{ $dueAmt == 0 && $agreed > 0 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $pct }}%"></div>
                    </div>
                  </td>
                  <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $t->payment_status }}</span></td>
                  <td>
                    <form method="POST" action="{{ route('freelancer.portal.task-status', $t->id) }}" class="mb-0">
                      @csrf
                      <select name="work_status" class="form-select form-select-sm frl-status-select" style="min-width:130px;font-weight:700;{{ $wsStyle }}" onchange="this.form.submit()">
                        @foreach(['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'] as $ws)
                          <option value="{{ $ws }}" @selected($t->work_status === $ws)>{{ $ws }}</option>
                        @endforeach
                      </select>
                    </form>
                  </td>
                  <td class="text-end">
                    <a href="{{ route('freelancer.portal.tasks.show', $t->id) }}" class="tbl-action-btn view" title="Open Full Task Details">
                      <i class="bi bi-eye"></i>
                    </a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No tasks assigned to you yet.</td></tr>
              @endforelse
              <tr class="portal-empty-row" data-empty-for="task" style="display:none;">
                <td colspan="7" class="text-center text-muted py-4">No tasks match the selected filter.</td>
              </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Section 3: Payment Ledger -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-bold mb-0"><i class="bi bi-receipt text-success me-2"></i>Payment Ledger</h6>
      <span class="fs-12 text-muted fw-600">Completed Outstanding: <strong class="{{ $stats['total_pending'] > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($stats['total_pending'], 2) }}</strong></span>
    </div>
    <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th>Date</th>
                <th>Project / Task</th>
                <th>Method</th>
                <th>Reference / UTR</th>
                <th>Notes</th>
                <th class="text-end">Amount (₹)</th>
              </tr>
            </thead>
            <tbody>
              @forelse($payments as $p)
                <tr>
                  <td class="tabular-nums">{{ \Carbon\Carbon::parse($p->payment_date)->format('d-m-Y') }}</td>
                  <td><span class="code-pill me-1">{{ $p->item_code }}</span> {{ $p->item_name }}</td>
                  <td><span class="badge-soft badge-soft-primary">{{ $p->payment_method }}</span></td>
                  <td class="fs-12 text-muted">{{ $p->transaction_ref ?: '—' }}</td>
                  <td class="fs-12">{{ $p->notes ?: '—' }}</td>
                  <td class="text-end fw-bold text-success tabular-nums">₹{{ number_format((float) $p->amount, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No payments received yet.</td></tr>
              @endforelse
            </tbody>
            <tfoot class="table-light">
              <tr>
                <td colspan="5" class="text-end fw-bold">Total Agreed: ₹{{ number_format($stats['total_agreed'], 2) }} &nbsp;|&nbsp; Total Received:</td>
                <td class="text-end fw-bold text-success tabular-nums">₹{{ number_format($stats['total_paid'], 2) }}</td>
              </tr>
              <tr>
                <td colspan="5" class="text-end fw-bold">Total Outstanding (Pending):</td>
                <td class="text-end fw-bold {{ $stats['total_pending'] > 0 ? 'text-danger' : 'text-success' }} tabular-nums">₹{{ number_format($stats['total_pending'], 2) }}</td>
              </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Project Detail Modals -->
  @foreach($assignments as $a)
    @php
      $pDue = max(0, (float) $a->agreed_amount - (float) $a->paid_amount);
      $scopeHtml = nl2br(preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary text-break">$1</a>', e($a->scope_notes ?: 'No additional scope notes provided.')));
    @endphp
    <div class="modal fade" id="portalProjModal{{ $a->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h6 class="modal-title fw-bold">
              <span class="code-pill me-2">{{ $a->project_code }}</span>{{ $a->project_name }}
            </h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body d-flex flex-column gap-3">
            <div class="row g-2 fs-13">
              <div class="col-md-4"><span class="text-muted">Role:</span> <strong>{{ $a->role_title ?: 'Freelance Deliverable' }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Due Date:</span> <strong>{{ $a->due_date ? \Carbon\Carbon::parse($a->due_date)->format('d-m-Y') : '—' }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Work Status:</span> <strong>{{ $a->work_status }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Agreed:</span> <strong class="tabular-nums">₹{{ number_format((float) $a->agreed_amount, 2) }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Paid:</span> <strong class="text-success tabular-nums">₹{{ number_format((float) $a->paid_amount, 2) }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Due:</span> <strong class="text-danger tabular-nums">₹{{ number_format($pDue, 2) }}</strong></div>
            </div>
            <div class="p-3 rounded bg-light fs-13">
              <div class="fw-600 mb-1">Scope &amp; Instructions</div>
              <div>{!! $scopeHtml !!}</div>
            </div>
            <div>
              <div class="fw-600 fs-13 mb-2">Drive / Reference Links</div>
              <div class="d-flex flex-wrap gap-2">
                @include('freelancers.partials.drive-links-badges', ['item' => $a])
                @if(empty($a->drive_links) && empty($a->drive_link))
                  <span class="text-muted fs-12">No drive links attached.</span>
                @endif
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
  @endforeach

  <!-- Task Detail Modals -->
  @foreach($tasks as $t)
    @php
      $tDue = max(0, (float) $t->agreed_amount - (float) $t->paid_amount);
      $descHtml = nl2br(preg_replace('~(https?://[^\s<]+)~i', '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-primary text-break">$1</a>', e($t->description ?: 'No additional task instructions provided.')));
    @endphp
    <div class="modal fade" id="portalTaskModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h6 class="modal-title fw-bold">
              <span class="code-pill me-2">{{ $t->task_code }}</span>{{ $t->task_title }}
            </h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body d-flex flex-column gap-3">
            <div class="row g-2 fs-13">
              <div class="col-md-4"><span class="text-muted">Project:</span> <strong>{{ $t->project_name ?: 'Standalone Task' }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Priority:</span> <strong>{{ $t->priority }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Qty:</span> <strong>{{ $t->qty ?? 1 }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Due Date:</span> <strong>{{ $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') : '—' }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Agreed:</span> <strong class="tabular-nums">₹{{ number_format((float) $t->agreed_amount, 2) }}</strong></div>
              <div class="col-md-4"><span class="text-muted">Paid / Due:</span> <strong class="text-success tabular-nums">₹{{ number_format((float) $t->paid_amount, 0) }}</strong> / <strong class="text-danger tabular-nums">₹{{ number_format($tDue, 0) }}</strong></div>
            </div>
            <div class="p-3 rounded bg-light fs-13">
              <div class="fw-600 mb-1">Task Details &amp; Instructions</div>
              <div>{!! $descHtml !!}</div>
            </div>
            <div>
              <div class="fw-600 fs-13 mb-2">Drive / Reference Links</div>
              <div class="d-flex flex-wrap gap-2">
                @include('freelancers.partials.drive-links-badges', ['item' => $t])
                @if(empty($t->drive_links))
                  <span class="text-muted fs-12">No drive links attached.</span>
                @endif
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
  @endforeach
  @if($freelancer)
    <!-- Create Task Modal (Freelancer Portal) -->
    <div class="modal fade" id="createPortalTaskModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancer.portal.tasks.store') }}">
            @csrf
            <div class="modal-header">
              <h6 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-1"></i>Create New Task</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
              <div class="col-md-4">
                <label class="form-label">Task Code <span class="text-muted fs-11">(Auto)</span></label>
                <input type="text" class="form-control bg-light" value="{{ $nextTaskCode ?? 'Auto' }}" readonly>
              </div>
              <div class="col-md-8">
                <label class="form-label required">Task Title</label>
                <input type="text" name="task_title" class="form-control" value="{{ old('task_title') }}" placeholder="e.g. Digiyog Instagram Carousel" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Project (Optional)</label>
                <select name="freelancer_project_id" class="form-select">
                  <option value="">Standalone Task</option>
                  @foreach($assignments as $ap)
                    <option value="{{ $ap->id }}" @selected((int) old('freelancer_project_id') === (int) $ap->id)>
                      {{ $ap->project_code }} — {{ $ap->project_name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills rate × qty)</span></label>
                <select name="freelancer_category_id" class="form-select portal-cat-select">
                  <option value="">No category</option>
                  @foreach(($categories ?? collect()) as $cat)
                    <option value="{{ $cat->id }}" data-payment="{{ (float) $cat->default_payment }}" @selected((int) old('freelancer_category_id') === (int) $cat->id)>
                      {{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label required">Priority</label>
                <select name="priority" class="form-select" required>
                  @foreach(['Low', 'Medium', 'High', 'Critical'] as $pr)
                    <option value="{{ $pr }}" @selected(old('priority', 'Medium') === $pr)>{{ $pr }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label required">Qty</label>
                <input type="number" name="qty" class="form-control portal-cat-qty" min="1" value="{{ old('qty', 1) }}" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Task Amount (₹)</label>
                <input type="number" step="0.01" min="0" name="agreed_amount" class="form-control portal-cat-payment" value="{{ old('agreed_amount', 0) }}" placeholder="0">
                <div class="form-text fs-11 portal-rate-hint d-none"></div>
              </div>
              <div class="col-md-4">
                <label class="form-label">Work Status</label>
                <select name="work_status" class="form-select">
                  @foreach(['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'] as $ws)
                    <option value="{{ $ws }}" @selected(old('work_status', 'Assigned') === $ws)>{{ $ws }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
              </div>
              <div class="col-12">
                <label class="form-label">Description / Notes</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Details or deliverables for this task...">{{ old('description') }}</textarea>
              </div>
              @include('freelancers.partials.drive-links-input')
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check2-circle me-1"></i>Create Task</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
<script>
  (function () {
    const styleMap = {
      'Completed':   { bg: 'rgba(22,163,74,0.12)',  color: '#15803D', border: '#86EFAC' },
      'In Progress': { bg: 'rgba(37,99,235,0.12)',  color: '#1D4ED8', border: '#93C5FD' },
      'In Review':   { bg: 'rgba(217,119,6,0.14)',  color: '#B45309', border: '#FCD34D' },
      'On Hold':     { bg: 'rgba(220,38,38,0.10)',  color: '#B91C1C', border: '#FCA5A5' },
      'Assigned':    { bg: 'rgba(100,116,139,0.12)',color: '#334155', border: '#CBD5E1' }
    };
    const fmtInr = n => '₹' + Math.round(Number(n || 0)).toLocaleString('en-IN');

    function applyPortalFilters(statusFilter) {
      const bar = document.getElementById('portalFilterBar');
      if (!bar) return;

      const payVal = document.getElementById('portalPayFilter')?.value || '';
      const catVal = document.getElementById('portalCatFilter')?.value || '';
      const taskProjVal = document.getElementById('portalTaskProjectFilter')?.value || '';
      const resetBtn = document.getElementById('portalFilterReset');
      const rows = document.querySelectorAll('tr.portal-filter-row');

      let tabActive = 0, tabCompleted = 0, tabAll = 0;
      let scopeProj = 0, scopeTask = 0, scopeAgreed = 0, scopePaid = 0, scopeCompletedPending = 0;
      let visProj = 0, visTask = 0;
      let visAgreed = 0, visPaid = 0, visDue = 0;
      let projAgreed = 0, projDue = 0;
      let taskAgreed = 0, taskDue = 0;

      rows.forEach(row => {
        const payMatch = !payVal || row.dataset.payStatus === payVal;
        const catMatch = !catVal || row.dataset.category === catVal;
        const taskProjMatch = row.dataset.itemType !== 'task' || !taskProjVal || row.dataset.projectKey === taskProjVal;
        const matchesMeta = payMatch && catMatch;
        const matchesRowFilters = matchesMeta && taskProjMatch;
        const group = row.dataset.statusGroup;
        const agreed = parseFloat(row.dataset.agreed || '0') || 0;
        const paid = parseFloat(row.dataset.paid || '0') || 0;
        const due = parseFloat(row.dataset.due || '0') || 0;

        if (matchesRowFilters) {
          tabAll++;
          scopeAgreed += agreed;
          scopePaid += paid;
          if (row.dataset.itemType === 'project') scopeProj++;
          else scopeTask++;
          if (group === 'completed') {
            tabCompleted++;
            scopeCompletedPending += due;
          } else {
            tabActive++;
          }
        }

        const show = matchesRowFilters && (statusFilter === 'all' || group === statusFilter);
        row.style.display = show ? '' : 'none';

        if (show) {
          visAgreed += agreed;
          visPaid += paid;
          visDue += due;
          if (row.dataset.itemType === 'project') {
            visProj++;
            projAgreed += agreed;
            projDue += due;
          } else {
            visTask++;
            taskAgreed += agreed;
            taskDue += due;
          }
        }
      });

      const emptyProj = document.querySelector('tr.portal-empty-row[data-empty-for="project"]');
      const emptyTask = document.querySelector('tr.portal-empty-row[data-empty-for="task"]');
      const hasAnyProj = document.querySelectorAll('tr.portal-filter-row[data-item-type="project"]').length > 0;
      const hasAnyTask = document.querySelectorAll('tr.portal-filter-row[data-item-type="task"]').length > 0;
      if (emptyProj) emptyProj.style.display = (hasAnyProj && visProj === 0) ? '' : 'none';
      if (emptyTask) emptyTask.style.display = (hasAnyTask && visTask === 0) ? '' : 'none';

      const activeBadge = bar.querySelector('.portal-tab-count[data-count-for="active"]');
      const completedBadge = bar.querySelector('.portal-tab-count[data-count-for="completed"]');
      const allBadge = bar.querySelector('.portal-tab-count[data-count-for="all"]');
      if (activeBadge) activeBadge.textContent = String(tabActive);
      if (completedBadge) completedBadge.textContent = String(tabCompleted);
      if (allBadge) allBadge.textContent = String(tabAll);

      bar.querySelectorAll('.portal-status-tab').forEach(btn => {
        const isActive = btn.dataset.filter === statusFilter;
        btn.classList.toggle('active', isActive);
        const badge = btn.querySelector('.portal-tab-count');
        if (badge) {
          badge.className = isActive
            ? 'badge rounded-pill bg-white text-primary ms-1 portal-tab-count'
            : (btn.dataset.filter === 'completed'
              ? 'badge rounded-pill bg-success bg-opacity-10 text-success ms-1 portal-tab-count'
              : 'badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 portal-tab-count');
        }
      });

      const isMetaFiltered = Boolean(payVal) || Boolean(catVal) || Boolean(taskProjVal);
      if (resetBtn) resetBtn.classList.toggle('d-none', !isMetaFiltered && statusFilter === 'active');

      // Keep top KPI strip aligned with the Pay Status + Category scope (overall totals when unfiltered,
      // matching Admin detail pages so Pending Balance always reflects completed work receivable).
      const pct = scopeAgreed > 0 ? Math.min(100, Math.round((scopePaid / scopeAgreed) * 100)) : 0;
      const kpiCount = document.getElementById('portalKpiCount');
      const kpiCountMeta = document.getElementById('portalKpiCountMeta');
      const kpiAgreed = document.getElementById('portalKpiAgreed');
      const kpiAgreedMeta = document.getElementById('portalKpiAgreedMeta');
      const kpiPaid = document.getElementById('portalKpiPaid');
      const kpiPending = document.getElementById('portalKpiPending');

      if (kpiCount) kpiCount.textContent = `${scopeProj} / ${scopeTask}`;
      if (kpiCountMeta) kpiCountMeta.textContent = `${tabActive} Active • ${tabCompleted} Completed`;
      if (kpiAgreed) kpiAgreed.textContent = fmtInr(scopeAgreed);
      if (kpiAgreedMeta) kpiAgreedMeta.textContent = isMetaFiltered ? `Paid ${pct}% of filtered work` : `Paid ${pct}% of total contract`;
      if (kpiPaid) kpiPaid.textContent = fmtInr(scopePaid);
      if (kpiPending) kpiPending.textContent = fmtInr(scopeCompletedPending);

      const visAgreedEl = document.querySelector('#portalVisibleSummary .portal-vis-agreed');
      const visPaidEl = document.querySelector('#portalVisibleSummary .portal-vis-paid');
      const visDueEl = document.querySelector('#portalVisibleSummary .portal-vis-due');
      if (visAgreedEl) visAgreedEl.textContent = fmtInr(visAgreed);
      if (visPaidEl) visPaidEl.textContent = fmtInr(visPaid);
      if (visDueEl) visDueEl.textContent = fmtInr(visDue);

      const projBadge = document.getElementById('portalProjCountBadge');
      const projSumMeta = document.getElementById('portalProjSumMeta');
      const taskBadge = document.getElementById('portalTaskCountBadge');
      const taskSumMeta = document.getElementById('portalTaskSumMeta');
      if (projBadge) projBadge.textContent = `${visProj} Project(s)`;
      if (projSumMeta) projSumMeta.textContent = visProj > 0 ? `Agreed: ${fmtInr(projAgreed)} • Due: ${fmtInr(projDue)}` : '';
      if (taskBadge) taskBadge.textContent = `${visTask} Task(s)`;
      if (taskSumMeta) taskSumMeta.textContent = visTask > 0 ? `Agreed: ${fmtInr(taskAgreed)} • Due: ${fmtInr(taskDue)}` : '';
    }

    if (document.getElementById('portalFilterBar')) {
      applyPortalFilters('active');
    }

    function formatPortalAmount(val) {
      const n = Number(val);
      if (isNaN(n)) return '0';
      return Number.isInteger(n) ? String(n) : n.toFixed(2);
    }

    function syncPortalTaskRate(form) {
      if (!form) return;
      const catSelect = form.querySelector('.portal-cat-select');
      const qtyInput = form.querySelector('.portal-cat-qty');
      const amtInput = form.querySelector('.portal-cat-payment');
      const hintEl = form.querySelector('.portal-rate-hint');
      if (!catSelect || !amtInput) return;

      const opt = catSelect.options[catSelect.selectedIndex];
      const unitRate = opt && opt.value !== '' ? (parseFloat(opt.dataset.payment || '0') || 0) : null;
      const qty = Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1);

      if (unitRate !== null && unitRate > 0) {
        const total = unitRate * qty;
        amtInput.value = formatPortalAmount(total);
        amtInput.readOnly = true;
        amtInput.classList.add('bg-light');
        if (hintEl) {
          hintEl.textContent = `Auto: ₹${formatPortalAmount(unitRate)} × ${qty} = ₹${formatPortalAmount(total)}`;
          hintEl.classList.remove('d-none');
        }
      } else {
        amtInput.readOnly = false;
        amtInput.classList.remove('bg-light');
        if (hintEl) {
          hintEl.textContent = '';
          hintEl.classList.add('d-none');
        }
      }
    }

    const portalCreateForm = document.querySelector('#createPortalTaskModal form');
    if (portalCreateForm) syncPortalTaskRate(portalCreateForm);

    document.addEventListener('input', function (e) {
      if (e.target.matches('.portal-cat-qty')) {
        syncPortalTaskRate(e.target.closest('form'));
      }
    });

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
        return;
      }

      const tabBtn = e.target.closest('.portal-status-tab');
      if (tabBtn) {
        applyPortalFilters(tabBtn.dataset.filter || 'all');
        return;
      }
      if (e.target.closest('#portalFilterReset')) {
        const payEl = document.getElementById('portalPayFilter');
        const catEl = document.getElementById('portalCatFilter');
        const projEl = document.getElementById('portalTaskProjectFilter');
        if (payEl) payEl.value = '';
        if (catEl) catEl.value = '';
        if (projEl) projEl.value = '';
        applyPortalFilters('active');
      }
    });

    document.addEventListener('change', function (e) {
      if (e.target.matches('.portal-cat-select')) {
        syncPortalTaskRate(e.target.closest('form'));
      }
      if (e.target.matches('#portalPayFilter, #portalCatFilter, #portalTaskProjectFilter')) {
        const activeTab = document.querySelector('.portal-status-tab.active');
        applyPortalFilters(activeTab?.dataset.filter || 'active');
      }
      if (!e.target.matches('.frl-status-select')) return;
      const s = styleMap[e.target.value] || styleMap['Assigned'];
      e.target.style.backgroundColor = s.bg;
      e.target.style.color = s.color;
      e.target.style.borderColor = s.border;
    });
  })();
</script>
@endpush
