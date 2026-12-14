@extends('layouts.app')
@section('title', 'Dashboard — ' . auth()->user()->roleName())
@section('subtitle', 'Live metrics from MySQL database (digiyogerp) • ' . now()->setTimezone('Asia/Kolkata')->format('d-m-Y'))

@section('actions')
  <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Add Employee</a>
  <a href="{{ route('tasks.kanban') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-columns-gap me-1"></i>Kanban Board</a>
@endsection

@section('content')
  @if($employee)
  <div class="card mb-4 border-primary" style="border-width:1px;">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1">
          <span class="fw-600 fs-14">Live Attendance ({{ $employee->employee_code }})</span>
          @if($activeBreak)
            <span class="badge-soft badge-soft-warning">On Break</span>
          @elseif($activeSession)
            <span class="badge-soft badge-soft-success">Checked In (Active)</span>
          @else
            <span class="badge-soft badge-soft-secondary">Checked Out</span>
          @endif
        </div>
        <div class="live-clock" id="liveClockDisplay">--:--:--</div>
        <div class="fs-12 text-muted">Server-validated UTC stored • Displayed in Asia/Kolkata (IST)</div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <form method="POST" action="{{ route('attendance.checkin') }}">@csrf<button class="btn btn-success" @disabled($activeSession)><i class="bi bi-box-arrow-in-right me-1"></i>Check In</button></form>
        <form method="POST" action="{{ route('attendance.break.start') }}">@csrf<button class="btn btn-warning" @disabled(!$activeSession || $activeBreak)><i class="bi bi-cup-hot me-1"></i>Start Break</button></form>
        <form method="POST" action="{{ route('attendance.break.end') }}">@csrf<button class="btn btn-outline-warning" @disabled(!$activeBreak)><i class="bi bi-play-fill me-1"></i>End Break</button></form>
        <form method="POST" action="{{ route('attendance.checkout') }}">@csrf<button class="btn btn-danger" @disabled(!$activeSession || $activeBreak)><i class="bi bi-box-arrow-right me-1"></i>Check Out</button></form>
      </div>
    </div>
  </div>
  @endif

  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Total Employees</div><div class="kpi-value">{{ $stats['employees'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-people-fill"></i></div></div><div class="kpi-meta">Live count from MySQL</div></div></div>
    <div class="col-xl-3 col-md-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Present Today</div><div class="kpi-value">{{ $stats['present_today'] }}</div></div><div class="kpi-icon success"><i class="bi bi-person-check-fill"></i></div></div><div class="kpi-meta">{{ $stats['on_leave'] }} currently on leave</div></div></div>
    <div class="col-xl-3 col-md-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Active Projects</div><div class="kpi-value">{{ $stats['active_projects'] }}</div></div><div class="kpi-icon info"><i class="bi bi-kanban-fill"></i></div></div><div class="kpi-meta">{{ $stats['completed_projects'] }} completed</div></div></div>
    <div class="col-xl-3 col-md-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Open / Overdue Tasks</div><div class="kpi-value">{{ $stats['pending_tasks'] }} / {{ $stats['overdue_tasks'] }}</div></div><div class="kpi-icon danger"><i class="bi bi-exclamation-octagon-fill"></i></div></div><div class="kpi-meta">{{ $stats['total_tasks'] }} total tasks</div></div></div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-xl-8"><div class="card h-100"><div class="card-header">Monthly Task Completion Trend</div><div class="card-body"><div data-chart="monthly-tasks" style="min-height:280px;"></div></div></div></div>
    <div class="col-xl-4"><div class="card h-100"><div class="card-header">Employees by Department</div><div class="card-body"><div data-chart="dept-employees" style="min-height:280px;"></div></div></div></div>
  </div>

  <div class="row g-3">
    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center"><span>Projects Overview</span><a href="{{ route('projects.index') }}" class="fs-12">View All</a></div>
        <div class="table-responsive"><table class="table table-erp">
          <thead><tr><th>Code</th><th>Project</th><th>Progress</th><th>Status</th></tr></thead>
          <tbody>
            @foreach($projects as $p)
              <tr>
                <td class="fw-600">{{ $p->code }}</td>
                <td>{{ $p->name }}</td>
                <td><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:6px;width:70px;"><div class="progress-bar bg-primary" style="width:{{ $p->progress_percent }}%"></div></div><span class="fs-12 fw-600">{{ $p->progress_percent }}%</span></div></td>
                <td><span class="badge-soft badge-soft-{{ $p->status === 'Completed' ? 'success' : ($p->status === 'In Progress' ? 'primary' : 'secondary') }}">{{ $p->status }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table></div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center"><span>Pending Leave Approvals (Manager → HR)</span><a href="{{ route('leaves.index') }}" class="fs-12">Open Queue</a></div>
        <div class="table-responsive"><table class="table table-erp">
          <thead><tr><th>Req</th><th>Employee</th><th>Type</th><th>Days</th><th>Stage</th></tr></thead>
          <tbody>
            @forelse($pendingLeaves as $lv)
              <tr>
                <td class="fw-600">{{ $lv->request_code }}</td>
                <td>{{ $lv->first_name }} {{ $lv->last_name }}</td>
                <td>{{ $lv->leave_type_name }}</td>
                <td>{{ $lv->total_days }}</td>
                <td><span class="badge-soft badge-soft-{{ $lv->stage === 'HR Pending' ? 'info' : 'warning' }}">{{ $lv->stage }}</span></td>
              </tr>
            @empty
              <tr><td colspan="5" class="text-center text-muted py-4">No pending leave requests.</td></tr>
            @endforelse
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
@endsection
