@extends('layouts.app')
@section('title', $employee->first_name . ' ' . $employee->last_name)
@section('subtitle', $employee->employee_code . ' • ' . ($employee->department_name ?? 'Digyog'))
@section('actions')
  <div class="d-flex flex-wrap gap-2">
    @if(auth()->user()->hasPermission('tasks.view'))
      <a href="{{ route('tasks.daily', ['employee_id' => $employee->id, 'date' => $dailyWork->date ?? now('Asia/Kolkata')->toDateString()]) }}" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-calendar2-check me-1"></i>Daily Work
      </a>
    @endif
    <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Back to Listing</a>
  </div>
@endsection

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

  @if(isset($dailyWork))
    @php
      $fmtEmpMins = function (int $mins): string {
        if ($mins <= 0) return '0m';
        $h = intdiv($mins, 60);
        $m = $mins % 60;
        if ($h > 0 && $m > 0) return "{$h}h {$m}m";
        return $h > 0 ? "{$h}h" : "{$m}m";
      };
      $dwDisplay = \Carbon\Carbon::createFromFormat('Y-m-d', $dailyWork->date, 'Asia/Kolkata')->format('d M Y');
    @endphp
    <!-- Daily Work Summary Card -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check text-primary me-2"></i>Daily Work Summary</h6>
          <span class="badge-soft badge-soft-primary fs-11">{{ $dwDisplay }}</span>
        </div>
        <form method="GET" action="{{ route('employees.show', $employee->id) }}" class="d-flex flex-wrap align-items-center gap-2 mb-0">
          <input type="hidden" name="month" value="{{ $calMonth }}">
          <input type="hidden" name="year" value="{{ $calYear }}">
          <div class="btn-group btn-group-sm" role="group" aria-label="Daily work date navigation">
            <a href="{{ route('employees.show', ['id' => $employee->id, 'work_date' => $dailyWork->prev_date, 'month' => $calMonth, 'year' => $calYear]) }}" class="btn btn-outline-secondary" title="Previous Day">
              <i class="bi bi-chevron-left"></i>
            </a>
            <input type="date" name="work_date" value="{{ $dailyWork->date }}" class="form-control form-control-sm rounded-0 border-start-0 border-end-0" style="width:145px;" onchange="this.form.submit()">
            <a href="{{ route('employees.show', ['id' => $employee->id, 'work_date' => $dailyWork->next_date, 'month' => $calMonth, 'year' => $calYear]) }}" class="btn btn-outline-secondary" title="Next Day">
              <i class="bi bi-chevron-right"></i>
            </a>
          </div>
          @if(!$dailyWork->is_today)
            <a href="{{ route('employees.show', ['id' => $employee->id, 'month' => $calMonth, 'year' => $calYear]) }}" class="btn btn-sm btn-outline-primary">Today</a>
          @endif
        </form>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-3">
          <div class="col-md-3 col-6">
            <div class="p-3 rounded border bg-light text-center h-100">
              <div class="fs-11 text-muted text-uppercase fw-600">Assigned</div>
              <div class="fs-4 fw-bold text-primary tabular-nums mt-1">{{ $dailyWork->assigned_count }}</div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="p-3 rounded border bg-light text-center h-100">
              <div class="fs-11 text-muted text-uppercase fw-600">Completed</div>
              <div class="fs-4 fw-bold text-success tabular-nums mt-1">{{ $dailyWork->completed_count }}</div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="p-3 rounded border bg-light text-center h-100">
              <div class="fs-11 text-muted text-uppercase fw-600">In Progress</div>
              <div class="fs-4 fw-bold text-info tabular-nums mt-1">{{ $dailyWork->active_count }}</div>
            </div>
          </div>
          <div class="col-md-3 col-6">
            <div class="p-3 rounded border bg-light text-center h-100">
              <div class="fs-11 text-muted text-uppercase fw-600">Time Logged</div>
              <div class="fs-4 fw-bold tabular-nums mt-1">{{ $fmtEmpMins($dailyWork->tracked_minutes) }}</div>
            </div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="fs-12 fw-600 text-muted">Day Progress</span>
          <div class="progress flex-grow-1" style="height:6px;">
            <div class="progress-bar {{ $dailyWork->completed_count > 0 && $dailyWork->completion_rate >= 100 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $dailyWork->completion_rate }}%"></div>
          </div>
          <span class="fs-12 fw-bold tabular-nums">{{ $dailyWork->completion_rate }}%</span>
        </div>

        <div class="row g-3">
          <div class="col-lg-6">
            <div class="fw-bold fs-12 text-success mb-2">
              <i class="bi bi-check-circle-fill me-1"></i>Completed on {{ \Carbon\Carbon::createFromFormat('Y-m-d', $dailyWork->date, 'Asia/Kolkata')->format('d-m-Y') }} ({{ $dailyWork->completed_count }})
            </div>
            @if($dailyWork->completed_tasks->isNotEmpty())
              <div class="d-flex flex-column gap-2">
                @foreach($dailyWork->completed_tasks as $ct)
                  @php $doneTime = \Carbon\Carbon::parse($ct->completed_at ?? $ct->updated_at, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A'); @endphp
                  <div class="border rounded p-2 d-flex justify-content-between align-items-start gap-2 fs-12">
                    <div>
                      <div class="fw-600"><span class="code-pill me-1" style="font-size:10px;padding:1px 6px;">{{ $ct->code }}</span>{{ $ct->title }}</div>
                      <div class="fs-11 text-muted mt-1">{{ $ct->project_name }} @if($ct->category_name) • {{ $ct->category_name }} @endif</div>
                    </div>
                    <span class="badge-soft badge-soft-success tabular-nums flex-shrink-0">{{ $doneTime }}</span>
                  </div>
                @endforeach
              </div>
            @else
              <div class="text-muted fs-12">No tasks completed on this date.</div>
            @endif
          </div>

          <div class="col-lg-6">
            <div class="fw-bold fs-12 text-primary mb-2">
              <i class="bi bi-list-task me-1"></i>Assigned on {{ \Carbon\Carbon::createFromFormat('Y-m-d', $dailyWork->date, 'Asia/Kolkata')->format('d-m-Y') }} ({{ $dailyWork->assigned_count }})
            </div>
            @if($dailyWork->assigned_tasks->isNotEmpty())
              <div class="d-flex flex-column gap-2">
                @foreach($dailyWork->assigned_tasks as $at)
                  @php
                    $atTone = match($at->status) {
                      'Completed' => 'success', 'Overdue' => 'danger', 'In Progress' => 'primary', 'In Review' => 'warning', default => 'secondary',
                    };
                  @endphp
                  <div class="border rounded p-2 d-flex justify-content-between align-items-start gap-2 fs-12">
                    <div>
                      <div class="fw-600"><span class="code-pill me-1" style="font-size:10px;padding:1px 6px;">{{ $at->code }}</span>{{ $at->title }}</div>
                      <div class="fs-11 text-muted mt-1">{{ $at->project_name }} @if($at->category_name) • {{ $at->category_name }} @endif</div>
                    </div>
                    <span class="badge-soft badge-soft-{{ $atTone }} flex-shrink-0">{{ $at->status }}</span>
                  </div>
                @endforeach
              </div>
            @else
              <div class="text-muted fs-12">No tasks assigned on this date.</div>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif

  <div class="row g-3">
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span>Leave Balances ({{ $currentYear ?? now('Asia/Kolkata')->year }})</span>
        </div>
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th>Type</th>
                <th class="text-center">Quota</th>
                <th class="text-center">Used</th>
                <th class="text-center">Pending</th>
                <th class="text-end">Available</th>
              </tr>
            </thead>
            <tbody>
              @forelse($balances as $b)
                @php
                  $bExceeded = (float) ($b->exceeded_days ?? max(0, (float) $b->used - (float) ($b->allocated ?? 0)));
                  $bPending = (float) ($b->pending_days ?? 0);
                  $bAvailable = (float) $b->available;
                @endphp
                <tr>
                  <td>
                    <div class="fw-600">{{ $b->type_name }}</div>
                    @if(($b->carried_forward ?? 0) > 0)
                      <div class="fs-10 text-success">+{{ number_format((float) $b->carried_forward, 1) }} CF</div>
                    @endif
                  </td>
                  <td class="text-center tabular-nums">{{ number_format((float) ($b->allocated ?? 0), 1) }}</td>
                  <td class="text-center tabular-nums {{ (float) $b->used > 0 ? 'fw-600' : 'text-muted' }}">{{ number_format((float) $b->used, 1) }}</td>
                  <td class="text-center tabular-nums {{ $bPending > 0 ? 'text-warning fw-600' : 'text-muted' }}">{{ number_format($bPending, 1) }}</td>
                  <td class="text-end tabular-nums">
                    <div class="fw-bold {{ $bAvailable > 0 ? 'text-success' : 'text-muted' }}">{{ number_format($bAvailable, 1) }}</div>
                    @if($bExceeded > 0)
                      <span class="badge-soft badge-soft-danger fs-10 mt-1">LOP: {{ number_format($bExceeded, 1) }}</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-muted text-center py-3">No leave balances configured.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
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
                  <td><a href="{{ route('tasks.show', $t->id) }}" class="code-pill text-decoration-none">{{ $t->code }}</a></td>
                  <td>
                    <a href="{{ route('tasks.show', $t->id) }}" class="text-body text-decoration-none fw-500">{{ $t->title }}</a>
                    @if(!empty($t->drive_links))
                      <div class="d-flex flex-wrap gap-1 mt-1">
                        @include('freelancers.partials.drive-links-badges', ['item' => $t])
                      </div>
                    @endif
                  </td>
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
