@extends('layouts.app')
@section('title', 'Leave Management')
@section('subtitle', 'Track leave balances and multi-stage approvals (Employee → Manager → HR Final).')

@section('actions')
  @if(auth()->user()->hasPermission('leaves.approve_hr'))
    <form method="POST" action="{{ route('leaves.carry-forward') }}" class="d-inline" data-confirm="Carry forward unused Paid Leave balances from {{ $year ?? now()->year }} to {{ ($year ?? now()->year) + 1 }}?" data-confirm-title="Carry Forward Paid Leave?" data-confirm-btn="Yes, Carry Forward" data-confirm-icon="question">
      @csrf
      <input type="hidden" name="from_year" value="{{ $year ?? now()->year }}">
      <button type="submit" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-arrow-right-circle me-1"></i>Carry Forward Paid Leave
      </button>
    </form>
  @endif
  @if(auth()->user()->hasPermission('leaves.apply') || auth()->user()->employee())
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#applyLeaveModal">
      <i class="bi bi-plus-lg me-1"></i>Apply Leave
    </button>
  @endif
@endsection

@section('content')
  @php
    $totalReq = $requests->count();
    $mgrPending = $requests->where('stage', 'Manager Pending')->count();
    $hrPending = $requests->where('stage', 'HR Pending')->count();
    $approvedCount = $requests->where('stage', 'Final Approved')->count();
  @endphp

  <!-- KPI Summary Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Requests</div><div class="kpi-value tabular-nums">{{ $totalReq }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-calendar2-minus-fill"></i></div>
        </div>
        <div class="kpi-meta">All leave applications</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Manager Pending</div><div class="kpi-value tabular-nums">{{ $mgrPending }}</div></div>
          <div class="kpi-icon warning"><i class="bi bi-hourglass-split"></i></div>
        </div>
        <div class="kpi-meta">Stage 1 review</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">HR Final Pending</div><div class="kpi-value tabular-nums">{{ $hrPending }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-person-check-fill"></i></div>
        </div>
        <div class="kpi-meta">Stage 2 final review</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Final Approved</div><div class="kpi-value tabular-nums text-success">{{ $approvedCount }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">Balance updated</div>
      </div>
    </div>
  </div>

  <!-- Employee Leave Balances Strip (if employee profile exists) -->
  @if($balances->isNotEmpty())
    <div class="row g-3 mb-4">
      @foreach($balances as $b)
        <div class="col-xl-3 col-md-4 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="fs-11 text-uppercase fw-600 text-muted d-flex align-items-center gap-1">
                  <span>{{ $b->type_name }} ({{ $b->code }})</span>
                  @if(!empty($b->carry_forward))
                    <span class="badge-soft badge-soft-success fs-9">Carry Forward</span>
                  @endif
                </div>
                <div class="fs-18 fw-bold tabular-nums text-primary">{{ $b->available }} <span class="fs-12 fw-normal text-muted">days left</span></div>
                <div class="fs-11 text-muted">
                  Allocated: {{ $b->allocated }}
                  @if(($b->carried_forward ?? 0) > 0)
                    <span class="text-success fw-600">(+{{ $b->carried_forward }} CF)</span>
                  @endif
                  • Used: {{ $b->used }}
                </div>
              </div>
              <span class="kpi-icon info"><i class="bi bi-calendar2-heart"></i></span>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  <!-- Leave Approval Queue -->
  <div class="card border-0 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-bold">Leave Approval Queue</span>
      <span class="badge-soft badge-soft-primary"><span data-table-count="leaveTbl">{{ $requests->count() }}</span> Request(s)</span>
    </div>
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:230px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search employee, code, type..." data-table-search="leaveTbl">
        </div>
        <div class="d-inline-flex align-items-center gap-1 p-1 rounded-3 border" id="leaveStageFilter" style="background:rgba(148,163,184,0.08);">
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill active" data-stage="all">All</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="Manager Pending">Manager Pending</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="HR Pending">HR Pending</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="Final Approved">Approved</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="Rejected">Rejected</button>
        </div>
      </div>
    </div>
    <style>
      #leaveStageFilter .leave-pill { color: var(--dyg-text-muted, #64748B); background: transparent; transition: all 0.15s ease; }
      #leaveStageFilter .leave-pill.active { background: var(--dyg-surface, #FFFFFF); color: var(--dyg-text, #0F172A); box-shadow: 0 1px 3px rgba(15,23,42,0.1); }
    </style>

    <div class="table-responsive">
      <table class="table table-erp mb-0" id="leaveTbl">
        <thead>
          <tr>
            <th style="width:95px;">Code</th>
            <th>Employee</th>
            <th>Type &amp; Reason</th>
            <th>Dates &amp; Days</th>
            <th>Stage</th>
            <th>Balance</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($requests as $r)
            @php
              $tone = match($r->stage) {
                'Final Approved' => 'success',
                'Rejected' => 'danger',
                'HR Pending' => 'info',
                default => 'warning',
              };
            @endphp
            <tr class="leave-row" data-stage="{{ $r->stage }}">
              <td><span class="code-pill">{{ $r->request_code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="avatar avatar-sm" style="background:#2563EB;width:28px;height:28px;font-size:10px;">{{ strtoupper(substr($r->first_name,0,1).substr($r->last_name,0,1)) }}</span>
                  <div>
                    <div class="fw-600 fs-13">{{ $r->first_name }} {{ $r->last_name }}</div>
                    <div class="fs-11 text-muted">{{ $r->employee_code }}</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $r->leave_type_name }} <span class="badge-soft badge-soft-secondary fs-10">{{ $r->type_code }}</span></div>
                <div class="fs-11 text-muted">{{ \Illuminate\Support\Str::limit($r->reason, 48) }}</div>
              </td>
              <td class="fs-12 tabular-nums">
                <div class="fw-600">{{ \Carbon\Carbon::parse($r->from_date)->format('d M Y') }} → {{ \Carbon\Carbon::parse($r->to_date)->format('d M Y') }}</div>
                <div class="fs-11 text-muted">{{ $r->total_days }} day(s) • {{ $r->day_part }}</div>
              </td>
              <td><span class="badge-soft badge-soft-{{ $tone }}">{{ $r->stage }}</span></td>
              <td>
                @if($r->balance_deducted)
                  <span class="badge-soft badge-soft-success"><i class="bi bi-check-lg me-1"></i>Deducted</span>
                @else
                  <span class="badge-soft badge-soft-secondary">Pending</span>
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  @if($r->stage === 'Manager Pending' && auth()->user()->hasPermission('leaves.approve_manager'))
                    <form method="POST" action="{{ route('leaves.manager-approve', $r->id) }}" class="mb-0">@csrf
                      <button type="submit" class="btn btn-sm btn-outline-primary py-1 px-2 fs-11 fw-600">Mgr Approve</button>
                    </form>
                  @elseif($r->stage === 'HR Pending' && auth()->user()->hasPermission('leaves.approve_hr'))
                    <form method="POST" action="{{ route('leaves.hr-approve', $r->id) }}" class="mb-0">@csrf
                      <button type="submit" class="btn btn-sm btn-success py-1 px-2 fs-11 fw-600">HR Approve</button>
                    </form>
                  @endif
                  @if(in_array($r->stage, ['Manager Pending', 'HR Pending']) && (auth()->user()->hasPermission('leaves.approve_manager') || auth()->user()->hasPermission('leaves.approve_hr')))
                    <form method="POST" action="{{ route('leaves.reject', $r->id) }}" class="mb-0">@csrf
                      <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 fs-11 fw-600">Reject</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                  <i class="bi bi-calendar2-minus fs-3"></i>
                </div>
                <h6 class="fw-bold mb-1">No leave requests yet</h6>
                <p class="text-muted fs-13 mb-0">Click <strong>Apply Leave</strong> above to submit a new leave request.</p>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Apply Leave Modal -->
  <div class="modal fade" id="applyLeaveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('leaves.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-calendar2-plus text-primary"></i>Apply for Leave</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-6">
              <label class="form-label required">Leave Type</label>
              <select name="leave_type_id" class="form-select" required>
                @foreach($leaveTypes as $lt)
                  <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Duration</label>
              <select name="day_part" class="form-select" required>
                <option value="Full Day">Full Day</option>
                <option value="First Half">First Half</option>
                <option value="Second Half">Second Half</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">From Date</label>
              <input type="date" name="from_date" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">To Date</label>
              <input type="date" name="to_date" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-12">
              <label class="form-label required">Reason</label>
              <textarea name="reason" class="form-control" rows="3" placeholder="Explain reason for leave..." required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Submit Leave Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const pills = document.querySelectorAll('#leaveStageFilter .leave-pill');
    const rows = Array.from(document.querySelectorAll('#leaveTbl tbody tr.leave-row'));
    const countEl = document.querySelector('[data-table-count="leaveTbl"]');

    pills.forEach(btn => {
      btn.addEventListener('click', () => {
        pills.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const stage = btn.dataset.stage;
        let visible = 0;
        rows.forEach(row => {
          const match = stage === 'all' || row.dataset.stage === stage;
          row.style.display = match ? '' : 'none';
          if (match) visible++;
        });
        if (countEl) countEl.textContent = visible;
      });
    });
  })();
</script>
@endpush
