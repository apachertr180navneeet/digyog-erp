@extends('layouts.app')
@php $fullName = trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? '')); @endphp
@section('title', $fullName)
@section('subtitle', $freelancer->freelancer_code . ' • ' . ($freelancer->specialization ?: 'Freelancer Profile & Payout Ledger'))

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModalShow">
      <i class="bi bi-check2-square me-1"></i>Assign Task
    </button>
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignModalShow">
      <i class="bi bi-kanban me-1"></i>Assign Project
    </button>
    <a href="{{ route('freelancers.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back
    </a>
  </div>
@endsection

@section('content')
  @php
    $totalAgreed = (float) $assignments->sum('agreed_amount') + (float) $tasks->sum('agreed_amount');
    $totalPaid = (float) $assignments->sum('paid_amount') + (float) $tasks->sum('paid_amount');
    $totalPending = (float) $assignments->where('work_status', 'Completed')->sum(fn ($x) => max(0, (float) $x->agreed_amount - (float) $x->paid_amount))
      + (float) $tasks->where('work_status', 'Completed')->sum(fn ($x) => max(0, (float) $x->agreed_amount - (float) $x->paid_amount));
    $paidPct = $totalAgreed > 0 ? min(100, round(($totalPaid / $totalAgreed) * 100)) : 0;
  @endphp

  <style>
    .frl-profile-banner {
      border-radius: 14px;
      overflow: hidden;
      border: 1px solid rgba(15, 23, 42, 0.08);
    }
    .frl-profile-accent {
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

  <!-- Profile Overview Card -->
  <div class="card border-0 shadow-sm mb-4 frl-profile-banner">
    <div class="frl-profile-accent"></div>
    <div class="card-body p-4">
      <div class="row g-4 align-items-center">
        <div class="col-lg-7">
          <div class="d-flex align-items-start gap-3">
            <div class="position-relative flex-shrink-0">
              <div class="avatar rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm"
                   style="width:68px;height:68px;font-size:22px;background:{{ $freelancer->avatar_color ?? '#2563EB' }};">
                {{ strtoupper(substr($freelancer->first_name, 0, 1) . substr($freelancer->last_name ?: $freelancer->first_name, 0, 1)) }}
              </div>
              <span title="{{ $freelancer->status }}"
                    style="position:absolute;bottom:2px;right:2px;width:14px;height:14px;border-radius:50%;border:2px solid #fff;background:{{ $freelancer->status === 'Active' ? '#16A34A' : '#94A3B8' }};"></span>
            </div>
            <div>
              <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h4 class="fw-bold mb-0">{{ $fullName }}</h4>
                <span class="code-pill">{{ $freelancer->freelancer_code }}</span>
                <span class="badge-soft {{ $freelancer->status === 'Active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                  {{ $freelancer->status }}
                </span>
              </div>
              <div class="fs-13 text-muted d-flex flex-wrap gap-3 mb-2">
                <span><i class="bi bi-envelope me-1"></i>{{ $freelancer->email }}</span>
                @if($freelancer->phone)<span><i class="bi bi-telephone me-1"></i>{{ $freelancer->phone }}</span>@endif
                @if($freelancer->joined_date)<span><i class="bi bi-calendar3 me-1"></i>Joined {{ \Carbon\Carbon::parse($freelancer->joined_date)->format('d-m-Y') }}</span>@endif
              </div>
              <div class="d-flex flex-wrap gap-2">
                @if($freelancer->specialization)
                  <span class="badge-soft badge-soft-primary"><i class="bi bi-briefcase me-1"></i>{{ $freelancer->specialization }}</span>
                @endif
                <span class="badge-soft badge-soft-info">Rate: ₹{{ number_format((float) $freelancer->default_rate, 0) }} / {{ $freelancer->rate_type }}</span>
                @if($freelancer->portfolio_link)
                  <a href="{{ $freelancer->portfolio_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fs-11 fw-600">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Portfolio
                  </a>
                @endif
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="frl-info-box d-flex flex-column gap-2 fs-12">
            <div class="d-flex justify-content-between align-items-center">
              <span class="text-muted fw-600"><i class="bi bi-credit-card me-1"></i>Payout Details</span>
              @if($freelancer->upi_id)
                <span class="badge-soft badge-soft-success">UPI: {{ $freelancer->upi_id }}</span>
              @endif
            </div>
            @if($freelancer->bank_details)
              <div><strong>Bank:</strong> <span class="text-muted">{{ $freelancer->bank_details }}</span></div>
            @elseif(!$freelancer->upi_id)
              <div class="text-muted">No UPI / Bank details added yet.</div>
            @endif
            @if($freelancer->skills)
              <div class="d-flex flex-wrap gap-1 pt-1 border-top">
                <strong class="me-1">Skills:</strong>
                @foreach(array_filter(array_map('trim', explode(',', $freelancer->skills))) as $sk)
                  <span class="badge-soft badge-soft-secondary">{{ $sk }}</span>
                @endforeach
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Summary KPIs -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Projects / Tasks</div><div class="kpi-value" id="frlShowCount">{{ $assignments->count() }} / {{ $tasks->count() }}</div></div><div class="kpi-icon primary"><i class="bi bi-kanban"></i></div></div>
        <div class="kpi-meta" id="frlShowCountMeta">{{ $assignments->count() }} Project(s) • {{ $tasks->count() }} Task(s)</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Agreed (₹)</div><div class="kpi-value tabular-nums" id="frlShowAgreed">₹{{ number_format($totalAgreed, 0) }}</div></div><div class="kpi-icon info"><i class="bi bi-file-earmark-check"></i></div></div>
        <div class="kpi-meta" id="frlShowPaidPctMeta">Paid {{ $paidPct }}% of total contract</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Paid (₹)</div><div class="kpi-value text-success tabular-nums" id="frlShowPaid">₹{{ number_format($totalPaid, 0) }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle"></i></div></div>
        <div class="kpi-meta">{{ $payments->count() }} transaction(s) recorded</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Pending Balance (₹)</div><div class="kpi-value text-danger tabular-nums" id="frlShowPending">₹{{ number_format($totalPending, 0) }}</div></div><div class="kpi-icon danger"><i class="bi bi-wallet2"></i></div></div>
        <div class="kpi-meta">Completed work payable</div>
      </div>
    </div>
  </div>

  <!-- Section 1: Project Basis -->
  @php
    $showActiveProjCount = $assignments->where('work_status', '!=', 'Completed')->count();
    $showCompletedProjCount = $assignments->where('work_status', 'Completed')->count();
  @endphp
  <div class="card border-0 shadow-sm mb-4 frl-show-tab-section" data-frl-show-section="projects">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-kanban text-primary me-2"></i>Project-Basis Assignments</h6>
        @if($assignments->isNotEmpty())
          <div class="nav frl-seg-pills" role="tablist">
            <button type="button" class="nav-link btn btn-sm border-0 active frl-show-status-tab" data-filter="active" style="padding:4px 10px;font-size:12px;">
              Active <span class="badge rounded-pill bg-white text-primary ms-1 frl-show-tab-count" data-count-for="active">{{ $showActiveProjCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-show-status-tab" data-filter="completed" style="padding:4px 10px;font-size:12px;">
              Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 frl-show-tab-count" data-count-for="completed">{{ $showCompletedProjCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-show-status-tab" data-filter="all" style="padding:4px 10px;font-size:12px;">
              All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 frl-show-tab-count" data-count-for="all">{{ $assignments->count() }}</span>
            </button>
          </div>
        @endif
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 fs-11 tabular-nums">
        <span class="text-muted fw-600 frl-show-sum-meta"></span>
        <span class="badge-soft badge-soft-primary frl-show-vis-badge">{{ $showActiveProjCount }} Project(s)</span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-erp mb-0">
        <thead>
              <tr>
                <th>Project</th>
                <th>Role / Deliverable</th>
                <th>Terms</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
                <th class="text-end">Actions</th>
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
                  $workTone = match($a->work_status) { 'Completed' => 'success', 'In Progress' => 'primary', 'In Review' => 'warning', default => 'secondary' };
                  $statusGroup = $a->work_status === 'Completed' ? 'completed' : 'active';
                @endphp
                <tr class="frl-show-filter-row"
                    data-status-group="{{ $statusGroup }}"
                    data-agreed="{{ $agreed }}"
                    data-paid="{{ $paid }}"
                    data-due="{{ $dueAmt }}"
                    @if($statusGroup === 'completed') style="display:none;" @endif>
                  <td>
                    <div class="fw-600">{{ $a->project_name }}</div>
                    <div class="fs-11 text-muted d-flex align-items-center gap-2">
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $a->project_code }}</span>
                      @if(!empty($a->category_name))
                        <span class="badge rounded-pill" style="background:{{ $a->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $a->category_name }}</span>
                      @endif
                      @if($a->due_date)<span>Due {{ \Carbon\Carbon::parse($a->due_date)->format('d-m-Y') }}</span>@endif
                      @include('freelancers.partials.drive-links-badges', ['item' => $a])
                    </div>
                  </td>
                  <td class="fs-13">{{ $a->role_title ?: '—' }}</td>
                  <td><span class="badge-soft badge-soft-info">{{ $a->payment_type }}</span></td>
                  <td style="min-width:170px;">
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
                  <td><span class="badge-soft badge-soft-{{ $workTone }}">{{ $a->work_status }}</span></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#payShowModal{{ $a->id }}" title="Record Payment"><i class="bi bi-currency-rupee"></i></button>
                      <form method="POST" action="{{ route('freelancers.assignments.destroy', $a->id) }}" data-confirm="Remove project {{ $a->project_code }}?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Remove Project"><i class="bi bi-trash"></i></button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No project-basis assignments yet.</td></tr>
              @endforelse
              <tr class="frl-show-empty-row" style="display:none;">
                <td colspan="7" class="text-center text-muted py-4">No projects in this tab.</td>
              </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Section 2: Task Basis -->
  @php
    $showActiveTaskCount = $tasks->where('work_status', '!=', 'Completed')->count();
    $showCompletedTaskCount = $tasks->where('work_status', 'Completed')->count();
  @endphp
  <div class="card border-0 shadow-sm mb-4 frl-show-tab-section" data-frl-show-section="tasks">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-check2-square text-primary me-2"></i>Task-Basis Assignments</h6>
        @if($tasks->isNotEmpty())
          <div class="nav frl-seg-pills" role="tablist">
            <button type="button" class="nav-link btn btn-sm border-0 active frl-show-status-tab" data-filter="active" style="padding:4px 10px;font-size:12px;">
              Active <span class="badge rounded-pill bg-white text-primary ms-1 frl-show-tab-count" data-count-for="active">{{ $showActiveTaskCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-show-status-tab" data-filter="completed" style="padding:4px 10px;font-size:12px;">
              Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 frl-show-tab-count" data-count-for="completed">{{ $showCompletedTaskCount }}</span>
            </button>
            <button type="button" class="nav-link btn btn-sm border-0 frl-show-status-tab" data-filter="all" style="padding:4px 10px;font-size:12px;">
              All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 frl-show-tab-count" data-count-for="all">{{ $tasks->count() }}</span>
            </button>
          </div>
        @endif
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2 fs-11 tabular-nums">
        <span class="text-muted fw-600 frl-show-sum-meta"></span>
        <span class="badge-soft badge-soft-primary frl-show-vis-badge">{{ $showActiveTaskCount }} Task(s)</span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-erp mb-0">
        <thead>
              <tr>
                <th>Task</th>
                <th>Project</th>
                <th>Priority</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
                <th class="text-end">Actions</th>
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
                  $workTone = match($t->work_status) { 'Completed' => 'success', 'In Progress' => 'primary', 'In Review' => 'warning', default => 'secondary' };
                  $statusGroup = $t->work_status === 'Completed' ? 'completed' : 'active';
                @endphp
                <tr class="frl-show-filter-row"
                    data-status-group="{{ $statusGroup }}"
                    data-agreed="{{ $agreed }}"
                    data-paid="{{ $paid }}"
                    data-due="{{ $dueAmt }}"
                    @if($statusGroup === 'completed') style="display:none;" @endif>
                  <td>
                    <a href="{{ route('freelancers.tasks.show', $t->id) }}" class="fw-600 text-body text-decoration-none d-inline-block">{{ $t->task_title }}</a>
                    @if(!empty($t->description))
                      <div class="fs-11 text-muted mt-1">{{ $t->description }}</div>
                    @endif
                    <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-1 tabular-nums">
                      @php
                        $stCreatedIst = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                        $stAssignedLabel = (!empty($t->assigned_date) && $stCreatedIst && $stCreatedIst->toDateString() === \Carbon\Carbon::parse($t->assigned_date)->toDateString())
                          ? $stCreatedIst->format('d-m-Y, h:i A')
                          : (!empty($t->assigned_date) ? \Carbon\Carbon::parse($t->assigned_date)->format('d-m-Y') : ($stCreatedIst ? $stCreatedIst->format('d-m-Y, h:i A') : null));
                        $stCompletedRaw = $t->work_status === 'Completed' ? ($t->completed_at ?? $t->updated_at ?? null) : null;
                        $stCompletedLabel = $stCompletedRaw ? \Carbon\Carbon::parse($stCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                      @endphp
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $t->task_code }}</span>
                      @if(!empty($t->category_name))
                        <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                      @endif
                      @if($t->due_date)<span>• Due {{ \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') }}</span>@endif
                      @if($stAssignedLabel)<span>• Assigned: {{ $stAssignedLabel }}</span>@endif
                      @if($stCompletedLabel)<span class="text-success fw-600">• Completed: {{ $stCompletedLabel }}</span>@endif
                      @include('freelancers.partials.drive-links-badges', ['item' => $t])
                    </div>
                  </td>
                  <td class="fs-12">{{ $t->project_name ?: 'Standalone' }}</td>
                  <td><span class="badge-soft badge-soft-info">{{ $t->priority }}</span></td>
                  <td style="min-width:170px;">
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
                  <td><span class="badge-soft badge-soft-{{ $workTone }}">{{ $t->work_status }}</span></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route('freelancers.tasks.show', $t->id) }}" class="tbl-action-btn view" title="View Task Details & Links"><i class="bi bi-eye"></i></a>
                      <button type="button" class="tbl-action-btn view" data-bs-toggle="modal" data-bs-target="#payShowTaskModal{{ $t->id }}" title="Record Task Payment"><i class="bi bi-currency-rupee"></i></button>
                      <form method="POST" action="{{ route('freelancers.tasks.destroy', $t->id) }}" data-confirm="Remove task {{ $t->task_code }}?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Remove Task"><i class="bi bi-trash"></i></button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No task-basis assignments yet.</td></tr>
              @endforelse
              <tr class="frl-show-empty-row" style="display:none;">
                <td colspan="7" class="text-center text-muted py-4">No tasks in this tab.</td>
              </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Section 3: Payment Ledger -->
  <div class="mb-4">
      @php
        $projAgreed = (float) $assignments->sum('agreed_amount');
        $taskAgreed = (float) $tasks->sum('agreed_amount');
        $pendingItems = collect()
          ->merge($assignments->filter(fn($x) => $x->work_status === 'Completed' && (float)$x->agreed_amount > (float)$x->paid_amount)->map(fn($x) => (object)[
            'type' => 'Project', 'code' => $x->project_code, 'name' => $x->project_name,
            'agreed' => (float)$x->agreed_amount, 'paid' => (float)$x->paid_amount,
            'due' => max(0, (float)$x->agreed_amount - (float)$x->paid_amount),
            'modal' => '#payShowModal' . $x->id,
          ]))
          ->merge($tasks->filter(fn($x) => $x->work_status === 'Completed' && (float)$x->agreed_amount > (float)$x->paid_amount)->map(fn($x) => (object)[
            'type' => 'Task', 'code' => $x->task_code, 'name' => $x->task_title,
            'agreed' => (float)$x->agreed_amount, 'paid' => (float)$x->paid_amount,
            'due' => max(0, (float)$x->agreed_amount - (float)$x->paid_amount),
            'modal' => '#payShowTaskModal' . $x->id,
          ]));
      @endphp

      <!-- Ledger Accounting Summary -->
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="fs-11 text-muted text-uppercase fw-700">Total Agreed (Projects + Tasks)</div>
              <div class="fs-4 fw-bold tabular-nums mt-1">₹{{ number_format($totalAgreed, 2) }}</div>
              <div class="fs-11 text-muted">Projects: ₹{{ number_format($projAgreed, 0) }} • Tasks: ₹{{ number_format($taskAgreed, 0) }}</div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="fs-11 text-muted text-uppercase fw-700">Total Paid (Cleared)</div>
              <div class="fs-4 fw-bold text-success tabular-nums mt-1">₹{{ number_format($totalPaid, 2) }}</div>
              <div class="fs-11 text-muted">{{ $payments->count() }} payment transaction(s)</div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100" style="{{ $totalPending > 0 ? 'border-left:4px solid #DC2626 !important;' : 'border-left:4px solid #16A34A !important;' }}">
            <div class="card-body py-3">
              <div class="fs-11 text-muted text-uppercase fw-700">Total Outstanding (Pending)</div>
              <div class="fs-4 fw-bold {{ $totalPending > 0 ? 'text-danger' : 'text-success' }} tabular-nums mt-1">₹{{ number_format($totalPending, 2) }}</div>
              <div class="fs-11 {{ $totalPending > 0 ? 'text-danger' : 'text-success' }} fw-600">
                {{ $totalPending > 0 ? $pendingItems->count() . ' pending item(s) to clear' : 'All dues settled' }}
              </div>
            </div>
          </div>
        </div>
      </div>

      @if($pendingItems->isNotEmpty())
        <div class="card border-0 shadow-sm mb-3">
          <div class="card-header bg-transparent py-2 px-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold fs-13 text-danger"><i class="bi bi-exclamation-circle me-1"></i>Pending / Outstanding Breakdown</span>
            <span class="badge-soft badge-soft-danger tabular-nums">Outstanding: ₹{{ number_format($totalPending, 2) }}</span>
          </div>
          <div class="table-responsive">
            <table class="table table-erp mb-0">
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Project / Task</th>
                  <th>Agreed (₹)</th>
                  <th>Paid (₹)</th>
                  <th>Outstanding (₹)</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                @foreach($pendingItems as $pi)
                  <tr>
                    <td><span class="badge-soft badge-soft-info">{{ $pi->type }}</span></td>
                    <td><span class="code-pill me-1">{{ $pi->code }}</span> <span class="fw-600">{{ $pi->name }}</span></td>
                    <td class="tabular-nums">₹{{ number_format($pi->agreed, 2) }}</td>
                    <td class="text-success tabular-nums">₹{{ number_format($pi->paid, 2) }}</td>
                    <td class="text-danger fw-bold tabular-nums">₹{{ number_format($pi->due, 2) }}</td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-success py-0 px-2 fs-12" data-bs-toggle="modal" data-bs-target="{{ $pi->modal }}">
                        <i class="bi bi-currency-rupee"></i>Pay
                      </button>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-2 px-3 d-flex justify-content-between align-items-center">
          <span class="fw-bold fs-13"><i class="bi bi-receipt text-success me-1"></i>Paid Transactions</span>
          <span class="fs-12 text-muted">Total Paid: <strong class="text-success">₹{{ number_format($totalPaid, 2) }}</strong></span>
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
                <th>Recorded By</th>
                <th class="text-end">Paid Amount (₹)</th>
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
                  <td class="fs-12">{{ $p->recorded_by_name ?? 'Admin' }}</td>
                  <td class="text-end fw-bold text-success tabular-nums">₹{{ number_format((float) $p->amount, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-center text-muted py-5">No payments recorded yet.</td></tr>
              @endforelse
            </tbody>
            <tfoot class="table-light">
              <tr>
                <td colspan="6" class="text-end fw-bold">Total Agreed: ₹{{ number_format($totalAgreed, 2) }} &nbsp;|&nbsp; Total Paid:</td>
                <td class="text-end fw-bold text-success tabular-nums">₹{{ number_format($totalPaid, 2) }}</td>
              </tr>
              <tr>
                <td colspan="6" class="text-end fw-bold">Total Outstanding (Pending):</td>
                <td class="text-end fw-bold {{ $totalPending > 0 ? 'text-danger' : 'text-success' }} tabular-nums">₹{{ number_format($totalPending, 2) }}</td>
              </tr>
        </tfoot>
      </table>
    </div>
  </div>
  </div>

  <!-- Modals -->
  @foreach($assignments as $a)
    @php $rem = max(0, (float) $a->agreed_amount - (float) $a->paid_amount); @endphp
    <div class="modal fade" id="payShowModal{{ $a->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.payments.store', $a->id) }}">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-currency-rupee text-success me-1"></i>Record Payment — {{ $a->project_code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
              <div class="col-md-6"><label class="form-label required">Amount (₹)</label><input type="number" step="0.01" min="1" name="amount" class="form-control" value="{{ $rem > 0 ? $rem : '' }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
              <div class="col-md-6"><label class="form-label required">Method</label><select name="payment_method" class="form-select" required><option>UPI</option><option selected>Bank Transfer</option><option>Cash</option><option>Other</option></select></div>
              <div class="col-md-6"><label class="form-label">Transaction Ref</label><input type="text" name="transaction_ref" class="form-control"></div>
              <div class="col-12"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Record Payment</button></div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  @foreach($tasks as $t)
    @php $remT = max(0, (float) $t->agreed_amount - (float) $t->paid_amount); @endphp
    <div class="modal fade" id="payShowTaskModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('freelancers.tasks.payments.store', $t->id) }}">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-currency-rupee text-success me-1"></i>Record Task Payment — {{ $t->task_code }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
              <div class="col-md-6"><label class="form-label required">Amount (₹)</label><input type="number" step="0.01" min="1" name="amount" class="form-control" value="{{ $remT > 0 ? $remT : '' }}" required></div>
              <div class="col-md-6"><label class="form-label required">Payment Date</label><input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
              <div class="col-md-6"><label class="form-label required">Method</label><select name="payment_method" class="form-select" required><option>UPI</option><option selected>Bank Transfer</option><option>Cash</option><option>Other</option></select></div>
              <div class="col-md-6"><label class="form-label">Transaction Ref</label><input type="text" name="transaction_ref" class="form-control"></div>
              <div class="col-12"><label class="form-label">Notes</label><input type="text" name="notes" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Record Payment</button></div>
          </form>
        </div>
      </div>
    </div>
  @endforeach

  <div class="modal fade" id="assignModalShow" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.assign') }}">
          @csrf
          <input type="hidden" name="freelancer_id" value="{{ $freelancer->id }}">
          <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-kanban text-primary me-1"></i>Assign Freelance Project to {{ $fullName }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Project Code</label><input type="text" name="project_code" class="form-control" value="{{ $nextProjectCode }}" required></div>
            <div class="col-md-8"><label class="form-label required">Project Name</label><input type="text" name="project_name" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Client Name</label><input type="text" name="client_name" class="form-control"></div>
            <div class="col-md-6">
              <label class="form-label">Category <span class="text-muted fs-11">(Auto-fills payment)</span></label>
              <select name="freelancer_category_id" class="form-select frl-cat-select">
                <option value="">No category</option>
                @foreach($categories->whereIn('category_type', ['Both', 'Project']) as $cat)
                  <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}" data-paytype="{{ $cat->payment_type }}">{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4"><label class="form-label">Role / Deliverable</label><input type="text" name="role_title" class="form-control"></div>
            <div class="col-md-3"><label class="form-label required">Payment Type</label><select name="payment_type" class="form-select frl-cat-paytype" required><option selected>Fixed</option><option>Hourly</option><option>Milestone</option></select></div>
            <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="1" required></div>
            <div class="col-md-3"><label class="form-label required">Agreed Payment (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" required></div>
            <div class="col-md-6"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
            @include('freelancers.partials.drive-links-input')
            <div class="col-12"><label class="form-label">Scope / Notes</label><textarea name="scope_notes" class="form-control" rows="2"></textarea></div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">Assign Project</button></div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="assignTaskModalShow" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('freelancers.tasks.store') }}">
          @csrf
          <input type="hidden" name="freelancer_id" value="{{ $freelancer->id }}">
          <div class="modal-header"><h6 class="modal-title fw-bold"><i class="bi bi-check2-square text-primary me-1"></i>Assign Task to {{ $fullName }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Task Code</label><input type="text" name="task_code" class="form-control" value="{{ $nextTaskCode }}" required></div>
            <div class="col-md-8"><label class="form-label required">Task Title</label><input type="text" name="task_title" class="form-control" required></div>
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
                @foreach($categories->whereIn('category_type', ['Both', 'Task']) as $cat)
                  <option value="{{ $cat->id }}" data-payment="{{ $cat->default_payment }}">{{ $cat->name }} (₹{{ number_format((float) $cat->default_payment, 0) }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3"><label class="form-label required">Priority</label><select name="priority" class="form-select" required><option>Low</option><option selected>Medium</option><option>High</option><option>Critical</option></select></div>
            <div class="col-md-2"><label class="form-label required">Qty</label><input type="number" name="qty" class="form-control frl-cat-qty" min="1" value="1" required></div>
            <div class="col-md-3"><label class="form-label required">Task Payment (₹)</label><input type="number" step="0.01" min="0" name="agreed_amount" class="form-control frl-cat-payment" required></div>
            <div class="col-md-4"><label class="form-label">Due Date</label><input type="date" name="due_date" class="form-control"></div>
            <div class="col-12"><label class="form-label">Instructions</label><textarea name="description" class="form-control" rows="2"></textarea></div>
            @include('freelancers.partials.drive-links-input')
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">Assign Task</button></div>
        </form>
      </div>
    </div>
  </div>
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
    const fmtInr = n => '₹' + Math.round(Number(n || 0)).toLocaleString('en-IN');

    function applyShowTabFilter(sectionEl, filter) {
      if (!sectionEl) return;
      const rows = sectionEl.querySelectorAll('tbody tr.frl-show-filter-row');
      const emptyRow = sectionEl.querySelector('tbody tr.frl-show-empty-row');
      const visBadge = sectionEl.querySelector('.frl-show-vis-badge');
      const sumMeta = sectionEl.querySelector('.frl-show-sum-meta');
      const noun = sectionEl.dataset.frlShowSection === 'projects' ? 'Project(s)' : 'Task(s)';
      let activeCount = 0;
      let completedCount = 0;
      let visibleCount = 0;
      let visAgreed = 0;
      let visDue = 0;

      rows.forEach(row => {
        const group = row.dataset.statusGroup;
        if (group === 'completed') completedCount++;
        else activeCount++;

        const show = filter === 'all' || group === filter;
        row.style.display = show ? '' : 'none';
        if (show) {
          visibleCount++;
          visAgreed += parseFloat(row.dataset.agreed || '0') || 0;
          visDue += parseFloat(row.dataset.due || '0') || 0;
        }
      });

      if (emptyRow) emptyRow.style.display = (rows.length > 0 && visibleCount === 0) ? '' : 'none';
      if (visBadge) visBadge.textContent = `${visibleCount} ${noun}`;
      if (sumMeta) sumMeta.textContent = visibleCount > 0 ? `Agreed: ${fmtInr(visAgreed)} • Due: ${fmtInr(visDue)}` : '';

      const activeBadge = sectionEl.querySelector('.frl-show-tab-count[data-count-for="active"]');
      const completedBadge = sectionEl.querySelector('.frl-show-tab-count[data-count-for="completed"]');
      const allBadge = sectionEl.querySelector('.frl-show-tab-count[data-count-for="all"]');
      if (activeBadge) activeBadge.textContent = String(activeCount);
      if (completedBadge) completedBadge.textContent = String(completedCount);
      if (allBadge) allBadge.textContent = String(rows.length);

      sectionEl.querySelectorAll('.frl-show-status-tab').forEach(btn => {
        const isActive = btn.dataset.filter === filter;
        btn.classList.toggle('active', isActive);
        const badge = btn.querySelector('.frl-show-tab-count');
        if (badge) {
          badge.className = isActive
            ? 'badge rounded-pill bg-white text-primary ms-1 frl-show-tab-count'
            : (btn.dataset.filter === 'completed'
              ? 'badge rounded-pill bg-success bg-opacity-10 text-success ms-1 frl-show-tab-count'
              : 'badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 frl-show-tab-count');
        }
      });
    }

    document.querySelectorAll('.frl-show-tab-section').forEach(sec => {
      applyShowTabFilter(sec, 'active');
    });

    document.addEventListener('click', function (e) {
      const tabBtn = e.target.closest('.frl-show-status-tab');
      if (tabBtn) {
        applyShowTabFilter(tabBtn.closest('.frl-show-tab-section'), tabBtn.dataset.filter || 'active');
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
      const s = e.detail?.freelancer_stats;
      if (!s) return;
      const fmt = n => '₹' + Math.round(Number(n || 0)).toLocaleString('en-IN');
      const cnt = document.getElementById('frlShowCount');
      const cntM = document.getElementById('frlShowCountMeta');
      const ag = document.getElementById('frlShowAgreed');
      const pm = document.getElementById('frlShowPaidPctMeta');
      const pd = document.getElementById('frlShowPaid');
      const pn = document.getElementById('frlShowPending');
      if (cnt) cnt.textContent = `${s.assigned_projects} / ${s.assigned_tasks}`;
      if (cntM) cntM.textContent = `${s.assigned_projects} Project(s) • ${s.assigned_tasks} Task(s)`;
      if (ag) ag.textContent = fmt(s.total_agreed);
      const pct = s.total_agreed > 0 ? Math.min(100, Math.round((s.total_paid / s.total_agreed) * 100)) : 0;
      if (pm) pm.textContent = `Paid ${pct}% of total contract`;
      if (pd) pd.textContent = fmt(s.total_paid);
      if (pn) pn.textContent = fmt(s.total_pending);
      document.querySelectorAll('.frl-show-tab-section').forEach(sec => {
        const activeBtn = sec.querySelector('.frl-show-status-tab.active');
        applyShowTabFilter(sec, activeBtn?.dataset.filter || 'active');
      });
    });
  })();
</script>
@endpush
