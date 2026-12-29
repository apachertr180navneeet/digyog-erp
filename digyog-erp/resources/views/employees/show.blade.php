@extends('layouts.app')
@section('title', $employee->first_name . ' ' . $employee->last_name)
@section('subtitle', $employee->employee_code . ' • ' . ($employee->department_name ?? 'Digyog'))
@section('actions')<a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Back to Listing</a>@endsection

@section('content')
  <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    @if(!empty($employee->image_path))
      <img src="{{ asset($employee->image_path) }}" alt="{{ $employee->first_name }}" class="rounded-circle border" style="width:68px;height:68px;object-fit:cover;">
    @else
      <div class="avatar avatar-xl" style="background:{{ $employee->avatar_color }};">{{ strtoupper(substr($employee->first_name,0,1).substr($employee->last_name,0,1)) }}</div>
    @endif
    <div>
      <h4 class="fw-bold mb-1">{{ $employee->first_name }} {{ $employee->last_name }} <span class="fs-13 text-muted fw-normal">({{ $employee->employee_code }})</span></h4>
      <div class="fs-13 text-muted">{{ $employee->email }} • {{ $employee->phone }} • Joined {{ \Carbon\Carbon::parse($employee->joining_date)->format('d-m-Y') }}</div>
      <div class="mt-2 d-flex flex-wrap gap-2"><span class="badge-soft badge-soft-success">{{ $employee->status }}</span><span class="badge-soft badge-soft-primary">Monthly Ref: ₹{{ number_format($employee->monthly_salary) }}</span></div>
    </div>
  </div></div>

  <div class="row g-3">
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Leave Balances (2026)</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Type</th><th>Used</th><th>Available</th></tr></thead><tbody>@foreach($balances as $b)<tr><td>{{ $b->type_name }}</td><td>{{ $b->used }}</td><td class="fw-600 text-success">{{ $b->available }}</td></tr>@endforeach</tbody></table></div></div></div>
    @php
      $empActiveTasksCount = $tasks->where('status', '!=', 'Completed')->count();
      $empCompletedTasksCount = $tasks->where('status', 'Completed')->count();
    @endphp
    <div class="col-lg-4">
      <div class="card h-100" id="empTasksTabSection">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <span>Assigned Tasks</span>
          @if($tasks->isNotEmpty())
            <div class="nav emp-task-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:3px;border-radius:8px;display:inline-flex;gap:2px;">
              <button type="button" class="nav-link btn btn-sm border-0 active emp-task-tab" data-filter="active" style="border-radius:6px;padding:3px 8px;font-size:11px;font-weight:600;">
                Active <span class="badge rounded-pill bg-white text-primary ms-1 emp-task-count" data-count-for="active">{{ $empActiveTasksCount }}</span>
              </button>
              <button type="button" class="nav-link btn btn-sm border-0 emp-task-tab" data-filter="completed" style="border-radius:6px;padding:3px 8px;font-size:11px;font-weight:600;">
                Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 emp-task-count" data-count-for="completed">{{ $empCompletedTasksCount }}</span>
              </button>
              <button type="button" class="nav-link btn btn-sm border-0 emp-task-tab" data-filter="all" style="border-radius:6px;padding:3px 8px;font-size:11px;font-weight:600;">
                All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 emp-task-count" data-count-for="all">{{ $tasks->count() }}</span>
              </button>
            </div>
          @endif
        </div>
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead><tr><th>Code</th><th>Task</th><th>Dates</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($tasks as $t)
                @php
                  $tTone = match($t->status) {
                    'Completed' => 'success',
                    'Overdue' => 'danger',
                    'In Progress' => 'primary',
                    'In Review' => 'warning',
                    'Testing' => 'info',
                    default => 'secondary',
                  };
                  $tGroup = $t->status === 'Completed' ? 'completed' : 'active';
                  $tCreatedIst = !empty($t->created_at) ? \Carbon\Carbon::parse($t->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                  $tAssignedLabel = (!empty($t->start_date) && $tCreatedIst && $tCreatedIst->toDateString() === \Carbon\Carbon::parse($t->start_date)->toDateString())
                    ? $tCreatedIst->format('d-m-Y, h:i A')
                    : (!empty($t->start_date) ? \Carbon\Carbon::parse($t->start_date)->format('d-m-Y') : ($tCreatedIst ? $tCreatedIst->format('d-m-Y, h:i A') : null));
                  $tCompletedRaw = $t->status === 'Completed' ? ($t->completed_at ?? $t->updated_at ?? null) : null;
                  $tCompletedLabel = $tCompletedRaw ? \Carbon\Carbon::parse($tCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                @endphp
                <tr class="emp-task-row" data-status-group="{{ $tGroup }}" @if($tGroup === 'completed') style="display:none;" @endif>
                  <td>{{ $t->code }}</td>
                  <td>{{ $t->title }}</td>
                  <td class="fs-11 tabular-nums">
                    @if($tAssignedLabel)<div class="text-muted">Assigned: {{ $tAssignedLabel }}</div>@endif
                    @if($tCompletedLabel)<div class="text-success fw-600">Completed: {{ $tCompletedLabel }}</div>@endif
                    @if(!$tAssignedLabel && !$tCompletedLabel)<span class="text-muted">—</span>@endif
                  </td>
                  <td><span class="badge-soft badge-soft-{{ $tTone }}">{{ $t->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-muted text-center">No tasks assigned.</td></tr>
              @endforelse
              <tr class="emp-task-empty-row" style="display:none;">
                <td colspan="4" class="text-muted text-center py-3">No tasks in this tab.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Recent Attendance</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Net Mins</th><th>Status</th></tr></thead><tbody>@forelse($attendance as $a)<tr><td>{{ \Carbon\Carbon::parse($a->attendance_date)->format('d-m-Y') }}</td><td>{{ $a->net_minutes }}m</td><td><span class="badge-soft badge-soft-success">{{ $a->status }}</span></td></tr>@empty<tr><td colspan="3" class="text-muted text-center">No logs yet.</td></tr>@endforelse</tbody></table></div></div></div>
  </div>

  <div class="mt-4">
    @include('attendance._calendar_widget', [
      'calMonth' => $calMonth,
      'calYear' => $calYear,
      'calRecords' => $calRecords,
      'calEmployeeId' => $employee->id,
      'calRoute' => route('employees.show', $employee->id),
    ])
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const sec = document.getElementById('empTasksTabSection');
    if (!sec) return;
    const rows = sec.querySelectorAll('tbody tr.emp-task-row');
    const emptyRow = sec.querySelector('tbody tr.emp-task-empty-row');
    const buttons = sec.querySelectorAll('.emp-task-tab');

    function applyEmpTaskTab(filter) {
      let visible = 0;
      rows.forEach(row => {
        const show = filter === 'all' || row.dataset.statusGroup === filter;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
      });
      if (emptyRow) emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
      buttons.forEach(btn => {
        const isActive = btn.dataset.filter === filter;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#2563EB' : 'transparent';
        btn.style.color = isActive ? '#fff' : '#475569';
        btn.style.boxShadow = isActive ? '0 2px 6px rgba(37, 99, 235, 0.25)' : 'none';
        const badge = btn.querySelector('.emp-task-count');
        if (badge) {
          badge.className = isActive
            ? 'badge rounded-pill bg-white text-primary ms-1 emp-task-count'
            : (btn.dataset.filter === 'completed'
              ? 'badge rounded-pill bg-success bg-opacity-10 text-success ms-1 emp-task-count'
              : 'badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 emp-task-count');
        }
      });
    }

    if (buttons.length) {
      applyEmpTaskTab('active');
      buttons.forEach(btn => {
        btn.addEventListener('click', () => applyEmpTaskTab(btn.dataset.filter || 'active'));
      });
    }
  })();
</script>
@endpush
