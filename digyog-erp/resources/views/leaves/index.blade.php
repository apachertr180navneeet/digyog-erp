@extends('layouts.app')
@section('title', 'Leave Management')
@section('subtitle', 'Track leave balances and multi-stage approvals (Employee → Manager → HR Final).')

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    @if(auth()->user()->hasPermission('attendance.view') || auth()->user()->hasPermission('attendance.mark'))
      <a href="{{ route('attendance.calendar') }}" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-calendar3 me-1"></i>Attendance Calendar
      </a>
    @endif
    @if(auth()->user()->hasPermission('leaves.apply') || auth()->user()->employee() || auth()->user()->hasRole('admin') || auth()->user()->hasPermission('leaves.approve_hr'))
      <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#applyLeaveModal">
        <i class="bi bi-plus-lg me-1"></i>Apply Leave
      </button>
    @endif
  </div>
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
                <div class="fs-18 fw-bold tabular-nums {{ (float) $b->available > 0 ? 'text-primary' : 'text-muted' }}">
                  {{ number_format((float) $b->available, 1) }} <span class="fs-12 fw-normal text-muted">days left</span>
                  @if(($b->exceeded_days ?? 0) > 0)
                    <span class="badge-soft badge-soft-danger fs-10 ms-1">LOP: {{ number_format((float) $b->exceeded_days, 1) }}</span>
                  @endif
                </div>
                <div class="fs-11 text-muted">
                  Quota: {{ number_format((float) $b->allocated, 1) }}
                  @if(($b->carried_forward ?? 0) > 0)
                    <span class="text-success fw-600">(+{{ number_format((float) $b->carried_forward, 1) }} CF)</span>
                  @endif
                  • Used: {{ number_format((float) $b->used, 1) }}
                  @if(($b->pending_days ?? 0) > 0)
                    • <span class="text-warning fw-600">Pending: {{ number_format((float) $b->pending_days, 1) }}</span>
                  @endif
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
          <input type="search" id="leaveSearchInput" class="form-control" placeholder="Search employee, code, type...">
        </div>
        <div class="d-inline-flex align-items-center gap-1 p-1 rounded-3 border" id="leaveStageFilter" style="background:rgba(148,163,184,0.08);">
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill active" data-stage="all">All</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="Manager Pending">Manager Pending</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="HR Pending">HR Pending</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="Final Approved">Approved</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 leave-pill" data-stage="manual">Manual</button>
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
              $isManual = !empty($r->is_manual);
              $tone = match($r->stage) {
                'Final Approved' => 'success',
                'Rejected' => 'danger',
                'HR Pending' => 'info',
                default => 'warning',
              };
            @endphp
            <tr class="leave-row" data-stage="{{ $r->stage }}" data-manual="{{ $isManual ? '1' : '0' }}">
              <td><span class="code-pill">{{ $r->request_code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="avatar avatar-sm" style="background:{{ $isManual ? '#0891B2' : '#2563EB' }};width:28px;height:28px;font-size:10px;">{{ strtoupper(substr($r->first_name,0,1).substr($r->last_name,0,1)) }}</span>
                  <div>
                    <div class="fw-600 fs-13">{{ $r->first_name }} {{ $r->last_name }}</div>
                    <div class="fs-11 text-muted">{{ $r->employee_code }}</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $r->leave_type_name }} <span class="badge-soft {{ $isManual ? 'badge-soft-info' : 'badge-soft-secondary' }} fs-10">{{ $r->type_code }}</span></div>
                <div class="fs-11 text-muted">{{ \Illuminate\Support\Str::limit($r->reason, 48) }}</div>
              </td>
              <td class="fs-12 tabular-nums">
                @if($r->from_date === $r->to_date)
                  <div class="fw-600">{{ \Carbon\Carbon::parse($r->from_date)->format('d M Y') }}</div>
                @else
                  <div class="fw-600">{{ \Carbon\Carbon::parse($r->from_date)->format('d M Y') }} → {{ \Carbon\Carbon::parse($r->to_date)->format('d M Y') }}</div>
                @endif
                <div class="fs-11 text-muted">{{ $r->total_days }} day(s) • {{ $r->day_part }}</div>
              </td>
              <td>
                <span class="badge-soft badge-soft-{{ $tone }}">{{ $isManual ? $r->leave_type_name : $r->stage }}</span>
              </td>
              <td>
                @if($r->balance_deducted)
                  <span class="badge-soft badge-soft-success"><i class="bi bi-check-lg me-1"></i>Deducted</span>
                @else
                  <span class="badge-soft badge-soft-secondary">Pending</span>
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  @if($isManual)
                    @if(!empty($r->attendance_day_id) && auth()->user()->hasPermission('attendance.manage'))
                      <a href="{{ route('attendance.edit', $r->attendance_day_id) }}" class="btn btn-sm btn-outline-primary py-1 px-2 fs-11 fw-600">
                        <i class="bi bi-pencil me-1"></i>Edit
                      </a>
                    @else
                      <span class="fs-11 text-muted">Attendance</span>
                    @endif
                  @else
                    @if($r->stage === 'Manager Pending' && auth()->user()->hasRole('admin'))
                      <form method="POST" action="{{ route('leaves.manager-approve', $r->id) }}" class="mb-0">@csrf
                        <button type="submit" class="btn btn-sm btn-success py-1 px-2 fs-11 fw-600">Final Approve</button>
                      </form>
                    @elseif($r->stage === 'Manager Pending' && auth()->user()->hasPermission('leaves.approve_manager'))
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

  @if(($canApprove ?? false) && ($allBalances ?? collect())->isNotEmpty())
    <div class="card border-0 shadow-sm mt-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold"><i class="bi bi-calculator text-primary me-2"></i>All Employees Leave Balances ({{ $year }})</span>
        <span class="badge-soft badge-soft-info">{{ $allBalances->count() }} Record(s)</span>
      </div>
      <div class="table-responsive">
        <table class="table table-erp mb-0">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Leave Type</th>
              <th class="text-center">Quota</th>
              <th class="text-center">Carry Forward</th>
              <th class="text-center">Used</th>
              <th class="text-center">Pending</th>
              <th class="text-center">Available</th>
              <th class="text-center">LOP (Excess)</th>
            </tr>
          </thead>
          <tbody>
            @foreach($allBalances as $ab)
              @php
                $abExceeded = (float) ($ab->exceeded_days ?? max(0, (float) $ab->used - (float) $ab->allocated));
                $abPending = (float) ($ab->pending_days ?? 0);
              @endphp
              <tr>
                <td>
                  <a href="{{ route('employees.show', $ab->employee_id) }}" class="fw-600 text-decoration-none">{{ $ab->first_name }} {{ $ab->last_name }}</a>
                  <span class="fs-11 text-muted ms-1">({{ $ab->employee_code }})</span>
                </td>
                <td>{{ $ab->type_name }} <span class="badge-soft badge-soft-secondary fs-10">{{ $ab->type_code }}</span></td>
                <td class="text-center tabular-nums">{{ number_format((float) $ab->allocated, 1) }}</td>
                <td class="text-center tabular-nums {{ ($ab->carried_forward ?? 0) > 0 ? 'text-success fw-600' : 'text-muted' }}">{{ number_format((float) ($ab->carried_forward ?? 0), 1) }}</td>
                <td class="text-center tabular-nums {{ (float) $ab->used > 0 ? 'fw-600' : 'text-muted' }}">{{ number_format((float) $ab->used, 1) }}</td>
                <td class="text-center tabular-nums {{ $abPending > 0 ? 'text-warning fw-600' : 'text-muted' }}">{{ number_format($abPending, 1) }}</td>
                <td class="text-center tabular-nums fw-bold {{ (float) $ab->available > 0 ? 'text-success' : 'text-muted' }}">{{ number_format((float) $ab->available, 1) }}</td>
                <td class="text-center tabular-nums">
                  @if($abExceeded > 0)
                    <span class="badge-soft badge-soft-danger fw-bold">{{ number_format($abExceeded, 1) }}</span>
                  @else
                    <span class="text-muted">0.0</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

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
            @if((auth()->user()->hasRole('admin') || auth()->user()->hasPermission('leaves.approve_hr')) && ($activeEmployees ?? collect())->isNotEmpty())
              <div class="col-12">
                <label class="form-label">Employee <span class="text-muted fs-11">(Leave blank for self)</span></label>
                <select name="employee_id" class="form-select">
                  <option value="">{{ auth()->user()->employee() ? 'Myself' : 'Select employee...' }}</option>
                  @foreach($activeEmployees as $ae)
                    <option value="{{ $ae->id }}" @selected((int) old('employee_id') === (int) $ae->id)>
                      {{ trim($ae->first_name . ' ' . ($ae->last_name ?? '')) }} ({{ $ae->employee_code }})
                    </option>
                  @endforeach
                </select>
              </div>
            @endif
            @php $balByType = $balances->keyBy('leave_type_id'); @endphp
            <div class="col-md-6">
              <label class="form-label required">Leave Type</label>
              <select name="leave_type_id" class="form-select" required>
                @foreach($leaveTypes as $lt)
                  @php $bRow = $balByType->get($lt->id); @endphp
                  <option value="{{ $lt->id }}">
                    {{ $lt->name }} ({{ $lt->code }})@if($bRow) — {{ $bRow->available }} left @endif
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Duration</label>
              <select name="day_part" id="leaveDayPart" class="form-select" required>
                <option value="Full Day">Full Day</option>
                <option value="First Half">First Half (0.5 day)</option>
                <option value="Second Half">Second Half (0.5 day)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">From Date</label>
              <input type="date" name="from_date" id="leaveFromDate" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">To Date</label>
              <input type="date" name="to_date" id="leaveToDate" class="form-control" value="{{ date('Y-m-d') }}" required>
            </div>
            <div class="col-12">
              <div class="px-3 py-2 rounded bg-light border d-flex justify-content-between align-items-center fs-12">
                <span class="text-muted fw-600"><i class="bi bi-calculator me-1 text-primary"></i>Calculated Leave Days</span>
                <strong class="text-primary tabular-nums" id="leaveCalcDays">1 day(s)</strong>
              </div>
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
    const searchInput = document.getElementById('leaveSearchInput');
    const rows = Array.from(document.querySelectorAll('#leaveTbl tbody tr.leave-row'));
    const countEl = document.querySelector('[data-table-count="leaveTbl"]');
    let currentStage = 'all';

    function applyLeaveFilters() {
      const q = (searchInput?.value || '').trim().toLowerCase();
      let visible = 0;
      rows.forEach(row => {
        const matchStage = currentStage === 'all'
          || (currentStage === 'manual' ? row.dataset.manual === '1' : row.dataset.stage === currentStage);
        const matchSearch = !q || row.textContent.toLowerCase().includes(q);
        const show = matchStage && matchSearch;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      if (countEl) countEl.textContent = String(visible);
    }

    pills.forEach(btn => {
      btn.addEventListener('click', () => {
        pills.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentStage = btn.dataset.stage || 'all';
        applyLeaveFilters();
      });
    });
    if (searchInput) {
      searchInput.addEventListener('input', applyLeaveFilters);
    }

    const fromEl = document.getElementById('leaveFromDate');
    const toEl = document.getElementById('leaveToDate');
    const partEl = document.getElementById('leaveDayPart');
    const calcEl = document.getElementById('leaveCalcDays');

    function updateLeaveDays() {
      if (!fromEl || !toEl || !partEl || !calcEl) return;
      const isHalf = partEl.value !== 'Full Day';
      if (isHalf) {
        toEl.value = fromEl.value;
        toEl.readOnly = true;
        toEl.classList.add('bg-light');
        calcEl.textContent = '0.5 day(s)';
        return;
      }
      toEl.readOnly = false;
      toEl.classList.remove('bg-light');
      if (fromEl.value && toEl.value) {
        const d1 = new Date(fromEl.value + 'T00:00:00');
        const d2 = new Date(toEl.value + 'T00:00:00');
        if (d2 < d1) {
          toEl.value = fromEl.value;
          calcEl.textContent = '1 day(s)';
        } else {
          const diff = Math.round((d2 - d1) / 86400000) + 1;
          calcEl.textContent = diff + ' day(s)';
        }
      }
    }

    [fromEl, toEl, partEl].forEach(el => {
      if (el) el.addEventListener('change', updateLeaveDays);
    });
    updateLeaveDays();
  })();
</script>
@endpush
