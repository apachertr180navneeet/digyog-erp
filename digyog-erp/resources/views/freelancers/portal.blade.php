@extends('layouts.app')
@section('title', 'My Freelance Portal')
@section('subtitle', $freelancer ? (trim($freelancer->first_name . ' ' . ($freelancer->last_name ?? '')) . ' (' . $freelancer->freelancer_code . ') • Assigned projects, tasks & payouts.') : 'View your assigned freelance work and payment history.')

@section('content')
  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Projects &amp; Tasks</div><div class="kpi-value">{{ $stats['total_projects'] }} / {{ $stats['total_tasks'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-kanban"></i></div></div>
        <div class="kpi-meta">{{ $stats['active_work'] }} Active • {{ $stats['completed_work'] }} Completed</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Agreed (₹)</div><div class="kpi-value tabular-nums">₹{{ number_format($stats['total_agreed'], 0) }}</div></div><div class="kpi-icon info"><i class="bi bi-briefcase"></i></div></div>
        <div class="kpi-meta">Project + Task contracts</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Total Received (₹)</div><div class="kpi-value text-success tabular-nums">₹{{ number_format($stats['total_paid'], 0) }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle"></i></div></div>
        <div class="kpi-meta">Settled payouts</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top"><div><div class="kpi-label">Pending Balance (₹)</div><div class="kpi-value text-danger tabular-nums">₹{{ number_format($stats['total_pending'], 0) }}</div></div><div class="kpi-icon danger"><i class="bi bi-wallet2"></i></div></div>
        <div class="kpi-meta">Awaiting payout</div>
      </div>
    </div>
  </div>

  <!-- My Assigned Projects -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-bold mb-0"><i class="bi bi-kanban text-primary me-2"></i>My Assigned Projects (Project Basis)</h6>
      <span class="badge-soft badge-soft-primary">{{ $assignments->count() }} Project(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp mb-0">
        <thead>
          <tr>
            <th>Project</th>
            <th>Role &amp; Scope</th>
            <th>Due Date</th>
            <th>Agreed (₹)</th>
            <th>Paid (₹)</th>
            <th>Pending (₹)</th>
            <th>Pay Status</th>
            <th>Work Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($assignments as $a)
            @php
              $dueAmt = max(0, (float) $a->agreed_amount - (float) $a->paid_amount);
              $payTone = match($a->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
            @endphp
            <tr>
              <td>
                <div class="fw-600">{{ $a->project_name }}</div>
                <div class="fs-11 text-muted d-flex align-items-center gap-2">
                  <span>{{ $a->project_code }}</span>
                  @if(!empty($a->category_name))
                    <span class="badge rounded-pill" style="background:{{ $a->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $a->category_name }}</span>
                  @endif
                  @if($a->drive_link)
                    <a href="{{ $a->drive_link }}" target="_blank" class="text-primary text-decoration-none"><i class="bi bi-folder2-open"></i> Open Drive</a>
                  @endif
                </div>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $a->role_title ?: 'Freelance Deliverable' }}</div>
                @if($a->scope_notes)<div class="fs-11 text-muted">{{ $a->scope_notes }}</div>@endif
              </td>
              <td class="tabular-nums fs-12">{{ $a->due_date ? \Carbon\Carbon::parse($a->due_date)->format('d-m-Y') : '—' }}</td>
              <td class="fw-600 tabular-nums">₹{{ number_format((float) $a->agreed_amount, 0) }} <span class="fs-11 text-muted">({{ $a->payment_type }})</span></td>
              <td class="text-success fw-600 tabular-nums">₹{{ number_format((float) $a->paid_amount, 0) }}</td>
              <td class="text-danger fw-600 tabular-nums">₹{{ number_format($dueAmt, 0) }}</td>
              <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $a->payment_status }}</span></td>
              <td>
                <form method="POST" action="{{ route('freelancer.portal.status', $a->id) }}" class="mb-0">
                  @csrf
                  <select name="work_status" class="form-select form-select-sm" style="min-width:130px;font-weight:600;" onchange="this.form.submit()">
                    @foreach(['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'] as $ws)
                      <option value="{{ $ws }}" @selected($a->work_status === $ws)>{{ $ws }}</option>
                    @endforeach
                  </select>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No projects assigned to you yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- My Assigned Tasks -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
      <h6 class="fw-bold mb-0"><i class="bi bi-check2-square text-primary me-2"></i>My Assigned Tasks (Task Basis)</h6>
      <span class="badge-soft badge-soft-primary">{{ $tasks->count() }} Task(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp mb-0">
        <thead>
          <tr>
            <th>Task</th>
            <th>Project</th>
            <th>Priority &amp; Due</th>
            <th>Agreed (₹)</th>
            <th>Paid (₹)</th>
            <th>Pending (₹)</th>
            <th>Pay Status</th>
            <th>Work Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse($tasks as $t)
            @php
              $dueAmt = max(0, (float) $t->agreed_amount - (float) $t->paid_amount);
              $payTone = match($t->payment_status) { 'Paid' => 'success', 'Partial' => 'warning', default => 'danger' };
            @endphp
            <tr>
              <td>
                <div class="fw-600">{{ $t->task_title }}</div>
                <div class="fs-11 text-muted d-flex align-items-center gap-1 mt-1">
                  <span>{{ $t->task_code }}</span>
                  @if(!empty($t->category_name))
                    <span class="badge rounded-pill" style="background:{{ $t->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:2px 7px;">{{ $t->category_name }}</span>
                  @endif
                  @if($t->description)<span>• {{ $t->description }}</span>@endif
                </div>
              </td>
              <td class="fs-12">{{ $t->project_name ?: 'Standalone Task' }}</td>
              <td class="fs-12">
                <span class="badge-soft badge-soft-info">{{ $t->priority }}</span>
                <div class="text-muted tabular-nums mt-1">{{ $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') : '—' }}</div>
              </td>
              <td class="fw-600 tabular-nums">₹{{ number_format((float) $t->agreed_amount, 0) }}</td>
              <td class="text-success fw-600 tabular-nums">₹{{ number_format((float) $t->paid_amount, 0) }}</td>
              <td class="text-danger fw-600 tabular-nums">₹{{ number_format($dueAmt, 0) }}</td>
              <td><span class="badge-soft badge-soft-{{ $payTone }}">{{ $t->payment_status }}</span></td>
              <td>
                <form method="POST" action="{{ route('freelancer.portal.task-status', $t->id) }}" class="mb-0">
                  @csrf
                  <select name="work_status" class="form-select form-select-sm" style="min-width:130px;font-weight:600;" onchange="this.form.submit()">
                    @foreach(['Assigned', 'In Progress', 'In Review', 'Completed', 'On Hold'] as $ws)
                      <option value="{{ $ws }}" @selected($t->work_status === $ws)>{{ $ws }}</option>
                    @endforeach
                  </select>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No tasks assigned to you yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Payment History -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3">
      <h6 class="fw-bold mb-0"><i class="bi bi-receipt text-success me-2"></i>My Payment History</h6>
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
            <tr><td colspan="6" class="text-center text-muted py-4">No payments received yet.</td></tr>
          @endforelse
        </tbody>
        <tfoot class="table-light">
          <tr>
            <td colspan="5" class="text-end fw-bold">Total Agreed: ₹{{ number_format($stats['total_agreed'], 2) }} &nbsp;|&nbsp; Total Paid:</td>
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
@endsection
