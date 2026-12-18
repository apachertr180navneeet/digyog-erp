@extends('layouts.app')
@section('title', 'Command Center')
@section('subtitle', now()->setTimezone('Asia/Kolkata')->format('l, d F Y') . ' • Digyog IT Solutions')

@section('actions')
  @if(auth()->user()->hasRole('admin'))
    <a href="{{ route('freelancers.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-workspace me-1"></i>Freelancers</a>
    <a href="{{ route('freelancers.tasks') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-check2-square me-1"></i>Freelance Tasks</a>
  @endif
  @if(auth()->user()->hasPermission('projects.manage'))
    <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-folder-plus me-1"></i>Project</a>
  @endif
  @if(auth()->user()->hasPermission('employees.create'))
    <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Add Employee</a>
  @endif
@endsection

@section('content')
  @php
    $deptCount = \Illuminate\Support\Facades\DB::table('departments')->count();
    $teamCount = \Illuminate\Support\Facades\DB::table('teams')->count();
    $leaveTypeCount = \Illuminate\Support\Facades\DB::table('leave_types')->count();
    $payrollCount = \Illuminate\Support\Facades\DB::table('payroll_runs')->count();
    $attPct = $stats['employees'] > 0 ? round(($stats['present_today'] / $stats['employees']) * 100) : 0;
    $setupSteps = [
      ['Departments', $deptCount > 0, route('departments.index'), 'bi-building'],
      ['Employees', $stats['employees'] > 0, route('employees.create'), 'bi-people'],
      ['Projects', ($stats['active_projects'] + $stats['completed_projects']) > 0, route('projects.index'), 'bi-kanban'],
      ['Tasks', $stats['total_tasks'] > 0, route('tasks.index'), 'bi-check2-square'],
      ['Leave Types', $leaveTypeCount > 0, route('leaves.index'), 'bi-calendar2-check'],
    ];
    $doneCount = collect($setupSteps)->where(1, true)->count();
    $setupPct = round(($doneCount / count($setupSteps)) * 100);
  @endphp

  <style>
    .bento-card {
      background: var(--dyg-surface);
      border: 1px solid var(--dyg-border);
      border-radius: 16px;
      padding: 20px;
      height: 100%;
      box-shadow: var(--dyg-shadow-sm);
      transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
      position: relative;
      overflow: hidden;
    }
    .bento-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--dyg-shadow-md);
      border-color: rgba(37, 99, 235, 0.30);
    }
    .bento-navy {
      background: linear-gradient(155deg, #1E293B 0%, #0F172A 60%, #172554 100%);
      border-color: #1E293B;
      color: #F8FAFC;
    }
    .bento-blue {
      background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
      border-color: #2563EB;
      color: #FFFFFF;
    }
    .bento-label {
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--dyg-text-secondary);
    }
    .bento-navy .bento-label, .bento-blue .bento-label { color: rgba(226, 232, 240, 0.78); }
    .bento-big {
      font-size: 32px;
      font-weight: 800;
      letter-spacing: -0.03em;
      line-height: 1.1;
      font-variant-numeric: tabular-nums;
    }
    .ring-gauge {
      width: 78px;
      height: 78px;
      border-radius: 50%;
      display: grid;
      place-items: center;
      position: relative;
    }
    .ring-gauge::after {
      content: "";
      position: absolute;
      inset: 8px;
      border-radius: 50%;
      background: var(--dyg-surface);
    }
    .bento-navy .ring-gauge::after { background: #162032; }
    .ring-gauge span {
      position: relative;
      z-index: 2;
      font-size: 14px;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
    }
    .setup-tile {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 11px;
      border: 1px solid var(--dyg-border);
      background: var(--dyg-surface-alt);
      color: var(--dyg-text);
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      transition: all .15s ease;
    }
    .setup-tile:hover { border-color: var(--dyg-primary); color: var(--dyg-primary); }
    .setup-tile.done { border-color: rgba(22, 163, 74, 0.30); background: var(--dyg-success-soft); }
    .metric-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 5px 10px;
      border-radius: 99px;
      background: rgba(255,255,255,0.14);
      font-size: 11.5px;
      font-weight: 600;
    }
  </style>

  <!-- BENTO ROW 1: Asymmetric Hero Bento Grid -->
  <div class="row g-3 mb-3">
    <!-- Spotlight Card: Dark Navy Live Pulse -->
    <div class="col-xl-4 col-lg-6">
      <div class="bento-card bento-navy d-flex flex-column justify-content-between">
        <div class="d-flex justify-content-between align-items-start">
          <div>
            <div class="bento-label mb-1">Live Workspace</div>
            <div class="fs-5 fw-bold">{{ auth()->user()->name }}</div>
            <div class="fs-12 opacity-75">{{ auth()->user()->roleName() }} • {{ auth()->user()->email }}</div>
          </div>
          <span class="metric-pill"><span style="width:7px;height:7px;border-radius:50%;background:#4ADE80;"></span>IST</span>
        </div>

        <div class="my-4 d-flex align-items-end justify-content-between">
          <div>
            <div class="fs-12 opacity-75 mb-1">Current Time</div>
            <div class="bento-big text-white" id="liveClockDisplay">--:--:--</div>
          </div>
          <div class="ring-gauge" style="background:conic-gradient(#16A34A {{ $attPct * 3.6 }}deg, rgba(255,255,255,0.14) 0deg);">
            <span class="text-white">{{ $attPct }}%</span>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-2 pt-3 border-top border-white border-opacity-10">
          @if($employee)
            <form method="POST" action="{{ route('attendance.checkin') }}" class="flex-grow-1">@csrf<button class="btn btn-sm btn-success w-100" @disabled($activeSession)>Check In</button></form>
            <form method="POST" action="{{ route('attendance.checkout') }}" class="flex-grow-1">@csrf<button class="btn btn-sm btn-danger w-100" @disabled(!$activeSession || $activeBreak)>Check Out</button></form>
          @else
            <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-light text-dark w-100 fw-semibold"><i class="bi bi-clock-history me-1"></i>Open Attendance Console</a>
          @endif
        </div>
      </div>
    </div>

    <!-- Center 2x2 Compact Bento Metrics -->
    <div class="col-xl-5 col-lg-6">
      <div class="row g-3 h-100">
        <div class="col-6">
          <a href="{{ route('employees.index') }}" class="bento-card d-flex flex-column justify-content-between text-decoration-none text-body">
            <div class="d-flex justify-content-between"><span class="bento-label">Employees</span><i class="bi bi-people-fill text-primary fs-5"></i></div>
            <div class="mt-2"><div class="bento-big">{{ $stats['employees'] }}</div><div class="fs-12 text-muted mt-1"><span class="text-success fw-600">{{ $stats['present_today'] }}</span> present today</div></div>
          </a>
        </div>
        <div class="col-6">
          <a href="{{ route('projects.index') }}" class="bento-card d-flex flex-column justify-content-between text-decoration-none text-body">
            <div class="d-flex justify-content-between"><span class="bento-label">Projects</span><i class="bi bi-kanban-fill text-primary fs-5"></i></div>
            <div class="mt-2"><div class="bento-big">{{ $stats['active_projects'] }}</div><div class="fs-12 text-muted mt-1">{{ $stats['completed_projects'] }} completed</div></div>
          </a>
        </div>
        <div class="col-6">
          <a href="{{ route('tasks.index') }}" class="bento-card d-flex flex-column justify-content-between text-decoration-none text-body">
            <div class="d-flex justify-content-between"><span class="bento-label">Open Tasks</span><i class="bi bi-check2-square text-warning fs-5"></i></div>
            <div class="mt-2"><div class="bento-big">{{ $stats['pending_tasks'] }}</div><div class="fs-12 text-muted mt-1"><span class="text-danger fw-600">{{ $stats['overdue_tasks'] }}</span> overdue</div></div>
          </a>
        </div>
        <div class="col-6">
          <a href="{{ route('leaves.index') }}" class="bento-card d-flex flex-column justify-content-between text-decoration-none text-body">
            <div class="d-flex justify-content-between"><span class="bento-label">Leave Queue</span><i class="bi bi-calendar2-minus-fill text-danger fs-5"></i></div>
            <div class="mt-2"><div class="bento-big">{{ $stats['pending_leaves'] }}</div><div class="fs-12 text-muted mt-1">Mgr → HR pending</div></div>
          </a>
        </div>
      </div>
    </div>

    <!-- Royal Blue Spotlight: Payroll Card -->
    <div class="col-xl-3 col-lg-12">
      <div class="bento-card bento-blue d-flex flex-column justify-content-between">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="bento-label">Payroll Cycle</span>
            <i class="bi bi-cash-stack fs-4 opacity-75"></i>
          </div>
          <div class="bento-big mt-2">₹{{ number_format($stats['payroll_net']) }}</div>
          <div class="fs-12 opacity-75 mt-1">Attendance-Based Salary • {{ $payrollCount }} run(s)</div>
        </div>
        <div class="pt-3 mt-4 border-top border-white border-opacity-25">
          <div class="d-flex justify-content-between fs-12 mb-2 opacity-90">
            <span>Workflow</span><span class="fw-600">Draft → Mgr → HR</span>
          </div>
          <a href="{{ route('payroll.index') }}" class="btn btn-sm btn-light text-primary w-100 fw-bold">Manage Payroll <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
      </div>
    </div>
  </div>

  <!-- BENTO ROW 2: Chart + Freelance & Admin Quick Hub -->
  <div class="row g-3 mb-3">
    <div class="col-xl-8">
      <div class="bento-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <div class="bento-label mb-1">Delivery Velocity</div>
            <h6 class="fw-bold mb-0">Monthly Task Completion Trend</h6>
          </div>
          <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">View Reports</a>
        </div>
        <div data-chart="monthly-tasks" style="min-height:265px;"></div>
      </div>
    </div>

    <div class="col-xl-4">
      @if(auth()->user()->hasRole('admin'))
      @php
        $frlCount = \Illuminate\Support\Facades\DB::table('freelancers')->where('status', 'Active')->count();
        $frlProjCount = \Illuminate\Support\Facades\DB::table('freelancer_projects')->count();
        $frlTaskCount = \Illuminate\Support\Facades\DB::table('freelancer_tasks')->count();
        $frlPending = (float) \Illuminate\Support\Facades\DB::table('freelancer_projects')->where('work_status', 'Completed')->selectRaw('COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) as d')->value('d')
          + (float) \Illuminate\Support\Facades\DB::table('freelancer_tasks')->where('work_status', 'Completed')->selectRaw('COALESCE(SUM(GREATEST(0, agreed_amount - paid_amount)), 0) as d')->value('d');
      @endphp
      <div class="bento-card d-flex flex-column justify-content-between">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="bento-label mb-1">Freelance &amp; Admin</div>
              <h6 class="fw-bold mb-0">Quick Hub &amp; Payouts</h6>
            </div>
            <span class="badge-soft badge-soft-danger tabular-nums">Due: ₹{{ number_format($frlPending, 0) }}</span>
          </div>
          <div class="d-flex flex-column gap-2">
            <a href="{{ route('freelancers.index') }}" class="setup-tile">
              <i class="bi bi-person-workspace text-primary"></i>
              <span>Freelancers ({{ $frlCount }} Active)</span>
              <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
            </a>
            <a href="{{ route('freelancers.projects') }}" class="setup-tile">
              <i class="bi bi-kanban text-info"></i>
              <span>Freelance Projects ({{ $frlProjCount }})</span>
              <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
            </a>
            <a href="{{ route('freelancers.tasks') }}" class="setup-tile">
              <i class="bi bi-check2-square text-success"></i>
              <span>Freelance Tasks ({{ $frlTaskCount }})</span>
              <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
            </a>
            <a href="{{ route('geo-locations.index') }}" class="setup-tile">
              <i class="bi bi-geo-alt-fill text-warning"></i>
              <span>Geo-Location Login Control</span>
              <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
            </a>
            <a href="{{ route('chat.monitor') }}" class="setup-tile">
              <i class="bi bi-eye-fill text-danger"></i>
              <span>Admin Chat Monitor</span>
              <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
            </a>
          </div>
        </div>
      </div>
      @elseif(auth()->user()->hasPermission('settings.manage'))
      <div class="bento-card d-flex flex-column justify-content-between">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <div class="bento-label mb-1">Onboarding</div>
              <h6 class="fw-bold mb-0">ERP Setup Progress</h6>
            </div>
            <div class="ring-gauge" style="width:58px;height:58px;background:conic-gradient(#2563EB {{ $setupPct * 3.6 }}deg, var(--dyg-border) 0deg);">
              <span style="font-size:12px;">{{ $setupPct }}%</span>
            </div>
          </div>
          <div class="d-flex flex-column gap-2">
            @foreach($setupSteps as [$label, $done, $url, $icon])
              <a href="{{ $url }}" class="setup-tile {{ $done ? 'done' : '' }}">
                <i class="bi {{ $done ? 'bi-check-circle-fill text-success' : $icon . ' text-primary' }}"></i>
                <span>{{ $label }}</span>
                <i class="bi bi-chevron-right ms-auto fs-11 text-muted"></i>
              </a>
            @endforeach
          </div>
        </div>
      </div>
      @else
      <div class="bento-card d-flex flex-column justify-content-between">
        <div>
          <div class="bento-label mb-1">My Workspace</div>
          <h6 class="fw-bold mb-3">My Assigned Tasks</h6>
          <div class="d-flex flex-column gap-2">
            @forelse($myTasks->take(5) as $mt)
              <a href="{{ route('tasks.index') }}" class="setup-tile justify-content-between gap-2">
                <span class="text-truncate">{{ $mt->code }} — {{ $mt->title }}</span>
                <span class="badge-soft badge-soft-primary">{{ $mt->status }}</span>
              </a>
            @empty
              <div class="text-muted fs-13 py-4 text-center">No tasks assigned to you yet.</div>
            @endforelse
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>

  <!-- BENTO ROW 3: Projects + Efficiency Model -->
  <div class="row g-3">
    <div class="col-xl-7">
      <div class="bento-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <div class="bento-label mb-1">Active Portfolio</div>
            <h6 class="fw-bold mb-0">Projects Overview</h6>
          </div>
          <a href="{{ route('projects.index') }}" class="fs-12 fw-600">All Projects →</a>
        </div>
        <div class="table-responsive">
          <table class="table table-erp">
            <thead><tr><th>Code</th><th>Project</th><th>Progress</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($projects as $p)
                <tr>
                  <td class="fw-600">{{ $p->code }}</td>
                  <td><div class="fw-600">{{ $p->name }}</div><div class="fs-11 text-muted">{{ $p->client_name }}</div></td>
                  <td style="min-width:130px;"><div class="d-flex align-items-center gap-2"><div class="progress flex-grow-1" style="height:6px;"><div class="progress-bar bg-primary" style="width:{{ $p->progress_percent }}%"></div></div><span class="fs-12 fw-600">{{ $p->progress_percent }}%</span></div></td>
                  <td><span class="badge-soft badge-soft-{{ $p->status === 'Completed' ? 'success' : ($p->status === 'In Progress' ? 'primary' : 'secondary') }}">{{ $p->status }}</span></td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center py-4 text-muted">No projects yet. <a href="{{ route('projects.index') }}" class="fw-600">Create one →</a></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="bento-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <div class="bento-label mb-1">KPI Model (100%)</div>
            <h6 class="fw-bold mb-0">Efficiency Breakdown</h6>
          </div>
          <a href="{{ route('performance.index') }}" class="fs-12 fw-600">Configure →</a>
        </div>
        <div data-chart="efficiency-breakdown" style="min-height:220px;"></div>
      </div>
    </div>
  </div>
@endsection
