@extends('layouts.app')
@section('title', 'Daily Work Tracker')
@section('subtitle', 'Daily employee-wise summary of tasks assigned, completed, and time worked.')

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Back to Tasks
    </a>
  </div>
@endsection

@section('content')
  @php
    $fmtMins = function (int $mins): string {
      if ($mins <= 0) return '0m';
      $h = intdiv($mins, 60);
      $m = $mins % 60;
      if ($h > 0 && $m > 0) return "{$h}h {$m}m";
      return $h > 0 ? "{$h}h" : "{$m}m";
    };
    $displayDate = \Carbon\Carbon::createFromFormat('Y-m-d', $selectedDate, 'Asia/Kolkata')->format('d M Y (l)');
  @endphp

  <!-- Date & Employee Toolbar -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <form method="GET" action="{{ route('tasks.daily') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group" aria-label="Date navigation">
            <a href="{{ route('tasks.daily', array_filter(['date' => $prevDate, 'employee_id' => $selectedEmployeeId])) }}" class="btn btn-outline-secondary" title="Previous Day">
              <i class="bi bi-chevron-left"></i>
            </a>
            <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm rounded-0 border-start-0 border-end-0" style="width:150px;" onchange="this.form.submit()">
            <a href="{{ route('tasks.daily', array_filter(['date' => $nextDate, 'employee_id' => $selectedEmployeeId])) }}" class="btn btn-outline-secondary" title="Next Day">
              <i class="bi bi-chevron-right"></i>
            </a>
          </div>
          @if(!$isToday)
            <a href="{{ route('tasks.daily', array_filter(['employee_id' => $selectedEmployeeId])) }}" class="btn btn-sm btn-outline-primary">
              Today
            </a>
          @endif

          @if(!($isEmployee ?? false))
            <select name="employee_id" class="form-select form-select-sm" style="width:auto;min-width:190px;padding-right:2rem;" onchange="this.form.submit()">
              <option value="">All Employees</option>
              @foreach($allEmployees as $emp)
                <option value="{{ $emp->id }}" @selected((int) ($selectedEmployeeId ?? 0) === (int) $emp->id)>
                  {{ trim($emp->first_name . ' ' . ($emp->last_name ?? '')) }} ({{ $emp->employee_code }})
                </option>
              @endforeach
            </select>
          @endif

          <button type="submit" class="btn btn-sm btn-primary">Apply</button>
          @if($selectedEmployeeId || !$isToday)
            <a href="{{ route('tasks.daily') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="badge-soft badge-soft-primary fs-12">
            <i class="bi bi-calendar-event me-1"></i>{{ $displayDate }}
          </span>
          @if(!($isEmployee ?? false) && $rows->isNotEmpty())
            <div class="form-check form-switch mb-0 ms-1">
              <input class="form-check-input" type="checkbox" id="dailyWorkedOnlyToggle">
              <label class="form-check-label fs-12 fw-600 text-muted" for="dailyWorkedOnlyToggle">Worked only</label>
            </div>
          @endif
        </div>
      </form>
    </div>
  </div>

  <!-- Daily KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Employees Worked</div>
            <div class="kpi-value tabular-nums">{{ $stats['employees_worked'] }} / {{ $stats['employees_total'] }}</div>
          </div>
          <div class="kpi-icon primary"><i class="bi bi-people-fill"></i></div>
        </div>
        <div class="kpi-meta">Completed a task or logged time</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Tasks Assigned</div>
            <div class="kpi-value tabular-nums">{{ $stats['total_assigned'] }}</div>
          </div>
          <div class="kpi-icon info"><i class="bi bi-list-task"></i></div>
        </div>
        <div class="kpi-meta">Assigned on {{ \Carbon\Carbon::createFromFormat('Y-m-d', $selectedDate, 'Asia/Kolkata')->format('d-m-Y') }}</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Tasks Completed</div>
            <div class="kpi-value text-success tabular-nums">{{ $stats['total_completed'] }}</div>
          </div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">{{ $stats['completion_rate'] }}% completion rate for day</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Time Logged</div>
            <div class="kpi-value tabular-nums">{{ $fmtMins($stats['total_minutes']) }}</div>
          </div>
          <div class="kpi-icon warning"><i class="bi bi-stopwatch-fill"></i></div>
        </div>
        <div class="kpi-meta">Total tracked work time</div>
      </div>
    </div>
  </div>

  <!-- Employee Daily Breakdown Table -->
  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h6 class="fw-bold mb-0"><i class="bi bi-calendar2-check text-primary me-2"></i>Employee Daily Work Summary</h6>
      <span class="badge-soft badge-soft-primary" id="dailyRowCountBadge">{{ $rows->count() }} Employee(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp mb-0" id="dailyWorkTable">
        <thead>
          <tr>
            <th style="width:46px;" class="text-center">#</th>
            <th>Employee</th>
            <th class="text-center">Assigned</th>
            <th class="text-center">Completed</th>
            <th class="text-center">Active / In Progress</th>
            <th class="text-center">Time Logged</th>
            <th style="min-width:140px;">Day Progress</th>
            <th class="text-end" style="width:120px;">Details</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $row)
            @php
              $emp = $row->employee;
              $hasDetails = $row->completed_tasks->isNotEmpty() || $row->assigned_tasks->isNotEmpty();
            @endphp
            <tr class="daily-emp-row" data-worked="{{ $row->worked_today ? '1' : '0' }}">
              <td class="text-center text-muted fw-600 tabular-nums daily-row-num">{{ $loop->iteration }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="avatar avatar-sm" style="background:{{ $emp->avatar_color ?? '#2563EB' }};width:32px;height:32px;font-size:11px;">
                    {{ strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name ?: $emp->first_name, 0, 1)) }}
                  </span>
                  <div>
                    @if(!($isEmployee ?? false) && auth()->user()->hasPermission('employees.view'))
                      <a href="{{ route('employees.show', $emp->id) }}" class="fw-600 text-decoration-none d-block" style="line-height:1.25;">{{ $row->full_name }}</a>
                    @else
                      <div class="fw-600" style="line-height:1.25;">{{ $row->full_name }}</div>
                    @endif
                    <div class="fs-11 text-muted">{{ $emp->employee_code }}</div>
                  </div>
                </div>
              </td>
              <td class="text-center tabular-nums">
                <span class="badge-soft {{ $row->assigned_count > 0 ? 'badge-soft-info' : 'badge-soft-secondary' }}">{{ $row->assigned_count }}</span>
              </td>
              <td class="text-center tabular-nums">
                <span class="badge-soft {{ $row->completed_count > 0 ? 'badge-soft-success fw-bold' : 'badge-soft-secondary' }}">{{ $row->completed_count }}</span>
              </td>
              <td class="text-center tabular-nums">
                <span class="badge-soft {{ $row->active_count > 0 ? 'badge-soft-primary' : 'badge-soft-secondary' }}">{{ $row->active_count }}</span>
              </td>
              <td class="text-center tabular-nums fw-600 fs-13">{{ $fmtMins($row->tracked_minutes) }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="progress flex-grow-1" style="height:6px;">
                    <div class="progress-bar {{ $row->completed_count > 0 && $row->completion_rate >= 100 ? 'bg-success' : 'bg-primary' }}" style="width:{{ $row->completion_rate }}%"></div>
                  </div>
                  <span class="fs-11 fw-600 tabular-nums">{{ $row->completion_rate }}%</span>
                </div>
              </td>
              <td class="text-end">
                @if($hasDetails)
                  <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 fs-12 daily-detail-toggle" data-bs-toggle="collapse" data-bs-target="#dailyDetail{{ $emp->id }}" aria-expanded="false">
                    <i class="bi bi-chevron-down me-1"></i>Tasks
                  </button>
                @else
                  <span class="text-muted fs-12">—</span>
                @endif
              </td>
            </tr>
            @if($hasDetails)
              <tr class="daily-detail-row collapse" id="dailyDetail{{ $emp->id }}" data-parent-emp="{{ $emp->id }}">
                <td colspan="8" class="bg-light p-3">
                  <div class="row g-3">
                    <div class="col-lg-6">
                      <div class="fw-bold fs-12 text-success mb-2">
                        <i class="bi bi-check-circle-fill me-1"></i>Completed on {{ \Carbon\Carbon::createFromFormat('Y-m-d', $selectedDate, 'Asia/Kolkata')->format('d-m-Y') }} ({{ $row->completed_count }})
                      </div>
                      @if($row->completed_tasks->isNotEmpty())
                        <div class="d-flex flex-column gap-2">
                          @foreach($row->completed_tasks as $ct)
                            @php
                              $doneTime = \Carbon\Carbon::parse($ct->completed_at ?? $ct->updated_at, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A');
                            @endphp
                            <div class="bg-white border rounded p-2 d-flex justify-content-between align-items-start gap-2 fs-12">
                              <div>
                                <div class="fw-600">
                                  <span class="code-pill me-1" style="font-size:10px;padding:1px 6px;">{{ $ct->code }}</span>{{ $ct->title }}
                                </div>
                                <div class="fs-11 text-muted mt-1 d-flex flex-wrap gap-1 align-items-center">
                                  <span>{{ $ct->project_name }}</span>
                                  @if($ct->category_name)
                                    <span class="badge rounded-pill" style="background:{{ $ct->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:1px 6px;">{{ $ct->category_name }}</span>
                                  @endif
                                </div>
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
                        <i class="bi bi-list-task me-1"></i>Assigned on {{ \Carbon\Carbon::createFromFormat('Y-m-d', $selectedDate, 'Asia/Kolkata')->format('d-m-Y') }} ({{ $row->assigned_count }})
                      </div>
                      @if($row->assigned_tasks->isNotEmpty())
                        <div class="d-flex flex-column gap-2">
                          @foreach($row->assigned_tasks as $at)
                            @php
                              $atTone = match($at->status) {
                                'Completed' => 'success',
                                'Overdue' => 'danger',
                                'In Progress' => 'primary',
                                'In Review' => 'warning',
                                default => 'secondary',
                              };
                            @endphp
                            <div class="bg-white border rounded p-2 d-flex justify-content-between align-items-start gap-2 fs-12">
                              <div>
                                <div class="fw-600">
                                  <span class="code-pill me-1" style="font-size:10px;padding:1px 6px;">{{ $at->code }}</span>{{ $at->title }}
                                </div>
                                <div class="fs-11 text-muted mt-1 d-flex flex-wrap gap-1 align-items-center">
                                  <span>{{ $at->project_name }}</span>
                                  @if($at->category_name)
                                    <span class="badge rounded-pill" style="background:{{ $at->category_color ?? '#2563EB' }};color:#fff;font-size:10px;padding:1px 6px;">{{ $at->category_name }}</span>
                                  @endif
                                </div>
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
                </td>
              </tr>
            @endif
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted py-5">No employees found for the selected filter.</td>
            </tr>
          @endforelse
          <tr id="dailyEmptyWorkedRow" style="display:none;">
            <td colspan="8" class="text-center text-muted py-4">No employees completed tasks or logged time on this date.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const toggle = document.getElementById('dailyWorkedOnlyToggle');
    const empRows = Array.from(document.querySelectorAll('#dailyWorkTable tbody tr.daily-emp-row'));
    const emptyRow = document.getElementById('dailyEmptyWorkedRow');
    const badge = document.getElementById('dailyRowCountBadge');

    if (toggle && empRows.length) {
      toggle.addEventListener('change', () => {
        const workedOnly = toggle.checked;
        let visible = 0;
        empRows.forEach(row => {
          const show = !workedOnly || row.dataset.worked === '1';
          row.style.display = show ? '' : 'none';
          const btn = row.querySelector('.daily-detail-toggle');
          const targetId = btn?.getAttribute('data-bs-target');
          if (!show && targetId) {
            const detail = document.querySelector(targetId);
            if (detail) {
              detail.classList.remove('show');
            }
          }
          if (show) {
            visible++;
            const numCell = row.querySelector('.daily-row-num');
            if (numCell) numCell.textContent = String(visible);
          }
        });
        if (emptyRow) emptyRow.style.display = visible === 0 ? '' : 'none';
        if (badge) badge.textContent = visible + ' Employee(s)';
      });
    }
  })();
</script>
@endpush
