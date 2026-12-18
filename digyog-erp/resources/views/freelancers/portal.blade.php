@extends('layouts.app')
@section('title', 'My Freelance Portal')
@section('subtitle', $freelancer ? (trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? '')) . ' (' . $freelancer->freelancer_code . ') • Projects, tasks & payout ledger.') : 'View your assigned freelance work and payment history.')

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
      <div class="kpi-card" style="cursor:pointer;" onclick="document.getElementById('portal-tab-projects-btn').click()">
        <div class="kpi-top"><div><div class="kpi-label">Projects &amp; Tasks</div><div class="kpi-value">{{ $stats['total_projects'] }} / {{ $stats['total_tasks'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-kanban"></i></div></div>
        <div class="kpi-meta">{{ $stats['active_work'] }} Active • {{ $stats['completed_work'] }} Completed</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Agreed (₹)</div><div class="kpi-value tabular-nums">₹{{ number_format($stats['total_agreed'], 0) }}</div></div><div class="kpi-icon info"><i class="bi bi-briefcase"></i></div></div>
        <div class="kpi-meta">Paid {{ $paidPct }}% of total contract</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card" style="cursor:pointer;" onclick="document.getElementById('portal-tab-payments-btn').click()">
        <div class="kpi-top"><div><div class="kpi-label">Total Received (₹)</div><div class="kpi-value text-success tabular-nums">₹{{ number_format($stats['total_paid'], 0) }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle"></i></div></div>
        <div class="kpi-meta">{{ $payments->count() }} payout(s) received</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card" style="cursor:pointer;" onclick="document.getElementById('portal-tab-payments-btn').click()">
        <div class="kpi-top"><div><div class="kpi-label">Pending Balance (₹)</div><div class="kpi-value text-danger tabular-nums">₹{{ number_format($stats['total_pending'], 0) }}</div></div><div class="kpi-icon danger"><i class="bi bi-wallet2"></i></div></div>
        <div class="kpi-meta">Outstanding receivable</div>
      </div>
    </div>
  </div>

  <!-- Segmented Tabs -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <ul class="nav frl-seg-pills mb-0" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link active" id="portal-tab-projects-btn" data-bs-toggle="pill" data-bs-target="#portal-tab-projects" type="button" role="tab">
            <i class="bi bi-kanban me-1"></i>My Projects ({{ $assignments->count() }})
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="portal-tab-tasks-btn" data-bs-toggle="pill" data-bs-target="#portal-tab-tasks" type="button" role="tab">
            <i class="bi bi-check2-square me-1"></i>My Tasks ({{ $tasks->count() }})
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link" id="portal-tab-payments-btn" data-bs-toggle="pill" data-bs-target="#portal-tab-payments" type="button" role="tab">
            <i class="bi bi-receipt me-1"></i>Payment Ledger ({{ $payments->count() }})
          </button>
        </li>
      </ul>
      <span class="fs-12 text-muted fw-600">Outstanding: <strong class="{{ $stats['total_pending'] > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($stats['total_pending'], 2) }}</strong></span>
    </div>
  </div>

  <div class="tab-content">
    <!-- TAB 1: My Assigned Projects -->
    <div class="tab-pane fade show active" id="portal-tab-projects" role="tabpanel">
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th>Project</th>
                <th>Role &amp; Scope</th>
                <th>Due Date</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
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
                <tr>
                  <td>
                    <div class="fw-600">{{ $a->project_name }}</div>
                    <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-2 mt-1">
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $a->project_code }}</span>
                      @if(!empty($a->category_name))
                        <span class="badge rounded-pill" style="background:{{ $a->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $a->category_name }}</span>
                      @endif
                      @if($a->drive_link)
                        <a href="{{ $a->drive_link }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fs-11"><i class="bi bi-folder2-open"></i> Open Drive</a>
                      @endif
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
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No projects assigned to you yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 2: My Assigned Tasks -->
    <div class="tab-pane fade" id="portal-tab-tasks" role="tabpanel">
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th>Task</th>
                <th>Project</th>
                <th>Priority &amp; Due</th>
                <th>Payment Progress</th>
                <th>Pay Status</th>
                <th>Work Status</th>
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
                <tr>
                  <td>
                    <div class="fw-600">{{ $t->task_title }}</div>
                    @if(!empty($t->description))
                      <div class="fs-12 text-muted mt-1">{{ $t->description }}</div>
                    @endif
                    <div class="fs-11 text-muted d-flex flex-wrap align-items-center gap-1 mt-1">
                      <span class="code-pill" style="font-size:10px;padding:1px 6px;">{{ $t->task_code }}</span>
                      @if(!empty($t->category_name))
                        <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                      @endif
                      @if(($t->qty ?? 1) > 1)<span class="badge-soft badge-soft-secondary">Qty: {{ $t->qty }}</span>@endif
                    </div>
                  </td>
                  <td class="fs-12">{{ $t->project_name ?: 'Standalone Task' }}</td>
                  <td class="fs-12">
                    <span class="badge-soft badge-soft-info">{{ $t->priority }}</span>
                    <div class="text-muted tabular-nums mt-1">{{ $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') : '—' }}</div>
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
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No tasks assigned to you yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- TAB 3: Payment Ledger -->
    <div class="tab-pane fade" id="portal-tab-payments" role="tabpanel">
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100"><div class="card-body py-3"><div class="fs-11 text-muted text-uppercase fw-700">Total Agreed</div><div class="fs-4 fw-bold tabular-nums mt-1">₹{{ number_format($stats['total_agreed'], 2) }}</div></div></div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100"><div class="card-body py-3"><div class="fs-11 text-muted text-uppercase fw-700">Total Received</div><div class="fs-4 fw-bold text-success tabular-nums mt-1">₹{{ number_format($stats['total_paid'], 2) }}</div></div></div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100" style="{{ $stats['total_pending'] > 0 ? 'border-left:4px solid #DC2626 !important;' : 'border-left:4px solid #16A34A !important;' }}">
            <div class="card-body py-3">
              <div class="fs-11 text-muted text-uppercase fw-700">Total Outstanding (Pending)</div>
              <div class="fs-4 fw-bold {{ $stats['total_pending'] > 0 ? 'text-danger' : 'text-success' }} tabular-nums mt-1">₹{{ number_format($stats['total_pending'], 2) }}</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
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
    </div>
  </div>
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
    document.addEventListener('change', function (e) {
      if (!e.target.matches('.frl-status-select')) return;
      const s = styleMap[e.target.value] || styleMap['Assigned'];
      e.target.style.backgroundColor = s.bg;
      e.target.style.color = s.color;
      e.target.style.borderColor = s.border;
    });
  })();
</script>
@endpush
