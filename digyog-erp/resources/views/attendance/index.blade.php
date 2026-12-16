@extends('layouts.app')
@section('title', 'Attendance Management')
@section('subtitle', 'Live check-in/out, manual entries, corrections, and audit trail (IST).')

@section('actions')
  @if(auth()->user()->hasPermission('attendance.manage'))
    <a href="{{ route('attendance.manual.create') }}" class="btn btn-sm btn-primary">
      <i class="bi bi-plus-lg me-1"></i>Add Manual Attendance
    </a>
  @endif
  @if(auth()->user()->hasRole('admin'))
    <a href="{{ route('attendance.settings') }}" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-sliders me-1"></i>Settings
    </a>
  @endif
@endsection

@section('content')
  @include('attendance._nav')

  @php
    $startFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['shift_start'])->format('h:i A');
    $halfFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['half_day_after'])->format('h:i A');
    $endFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['shift_end'])->format('h:i A');
    $logoutFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['auto_logout_time'])->format('h:i A');
    $fmtDuration = function ($minutes) {
      $total = (int) round((float) ($minutes ?? 0));
      $h = intdiv($total, 60);
      $m = $total % 60;
      if ($h > 0 && $m > 0) return "{$h}h {$m}m";
      if ($h > 0) return "{$h}h";
      return "{$m}m";
    };
  @endphp

  <div class="policy-banner mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2">
      <i class="bi bi-clock-history text-primary fs-5"></i>
      <div><strong>Shift Policy:</strong> Check-In <strong>{{ $startFmt }} IST</strong> • Half Day if Check-In <strong>≥ {{ $halfFmt }} (+{{ $policy['half_day_after_hours'] }}h)</strong> or Net &lt; {{ $policy['full_day_hours'] }}h • Shift End <strong>{{ $endFmt }} IST ({{ $policy['full_day_hours'] }} hrs)</strong> • <strong>Auto Check-Out &amp; Logout daily at {{ $logoutFmt }} IST</strong>.</div>
    </div>
    @if(auth()->user()->hasRole('admin'))
      <a href="{{ route('attendance.settings') }}" class="btn btn-sm btn-primary text-nowrap"><i class="bi bi-pencil-square me-1"></i>Edit Policy</a>
    @endif
  </div>

  @if($employee)
  <div class="card mb-4 border-primary"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="d-flex align-items-center gap-2 mb-1"><strong>My Attendance Console ({{ $employee->employee_code }})</strong>
        @if($activeBreak)<span class="badge-soft badge-soft-warning">On Break</span>@elseif($activeSession)<span class="badge-soft badge-soft-success">Active Session</span>@else<span class="badge-soft badge-soft-secondary">Checked Out</span>@endif
      </div>
      <div class="live-clock" id="liveClockDisplay">--:--:--</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <form method="POST" action="{{ route('attendance.checkin') }}">@csrf<button class="btn btn-success" @disabled($activeSession)>Check In</button></form>
      <form method="POST" action="{{ route('attendance.break.start') }}">@csrf<button class="btn btn-warning" @disabled(!$activeSession || $activeBreak)>Start Break</button></form>
      <form method="POST" action="{{ route('attendance.break.end') }}">@csrf<button class="btn btn-outline-warning" @disabled(!$activeBreak)>End Break</button></form>
      <form method="POST" action="{{ route('attendance.checkout') }}">@csrf<button class="btn btn-danger" @disabled(!$activeSession || $activeBreak)>Check Out</button></form>
      <a href="{{ route('attendance.requests.index') }}" class="btn btn-outline-primary"><i class="bi bi-envelope-plus me-1"></i>Missed Attendance Request</a>
    </div>
  </div></div>
  @endif

  <div class="card mb-4">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="fw-bold fs-14">Daily Attendance — {{ \Carbon\Carbon::parse($today)->format('d-m-Y') }}</span>
      </div>
      <form method="GET" action="{{ route('attendance.index') }}" class="d-flex flex-wrap align-items-center gap-2">
        <input type="date" name="date" class="form-control form-control-sm" value="{{ $today }}" style="width:auto;">
        @if($employeesList->isNotEmpty())
          <select name="employee_id" class="form-select form-select-sm" style="width:auto;min-width:170px;">
            <option value="">All Employees</option>
            @foreach($employeesList as $empOpt)
              <option value="{{ $empOpt->id }}" @selected(request('employee_id') == $empOpt->id)>{{ $empOpt->first_name }} {{ $empOpt->last_name }}</option>
            @endforeach
          </select>
        @endif
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request('date') || request('employee_id'))
          <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary">Today</a>
        @endif
      </form>
    </div>
    <div class="table-responsive">
      <table class="table table-erp" id="dailyAttTbl">
        <thead>
          <tr>
            <th>Emp ID</th>
            <th>Name</th>
            <th>Department</th>
            <th>Check In / Out (IST)</th>
            <th>Gross</th>
            <th>Break</th>
            <th>Net</th>
            <th>Source / Tag</th>
            <th>Status</th>
            @if(auth()->user()->hasPermission('attendance.manage'))
              <th class="text-end">Action</th>
            @endif
          </tr>
        </thead>
        <tbody>
          @forelse($daily as $d)
            @php
              $stTone = match($d->status) {
                'Present' => 'success',
                'Late', 'Half Day' => 'warning',
                'Absent' => 'danger',
                'Leave', 'On Leave' => 'info',
                default => 'secondary',
              };
            @endphp
            <tr>
              <td class="fw-600"><span class="code-pill">{{ $d->employee_code }}</span></td>
              <td>
                <div class="fw-600">{{ $d->first_name }} {{ $d->last_name }}</div>
                @if(!empty($d->remarks))
                  <div class="fs-11 text-muted">{{ \Illuminate\Support\Str::limit($d->remarks, 40) }}</div>
                @endif
              </td>
              <td>{{ $d->dept_name ?? '—' }}</td>
              <td class="fs-12 tabular-nums">
                <div>In: <strong>{{ $d->first_check_in ? \Carbon\Carbon::parse($d->first_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</strong></div>
                <div class="text-muted">Out: {{ $d->last_check_out ? \Carbon\Carbon::parse($d->last_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</div>
              </td>
              <td class="tabular-nums">{{ $fmtDuration($d->gross_minutes) }}</td>
              <td class="tabular-nums">{{ $fmtDuration($d->break_minutes) }}</td>
              <td class="fw-600 tabular-nums">{{ $fmtDuration($d->net_minutes) }}</td>
              <td>
                <div class="d-flex flex-wrap align-items-center gap-1">
                  <span class="badge-soft badge-soft-secondary">{{ $d->source ?? 'Web' }}</span>
                  @if(($d->entry_type ?? 'Auto') === 'MANUAL ENTRY')
                    <span class="badge bg-primary text-white fs-10">MANUAL ENTRY</span>
                  @elseif(($d->entry_type ?? 'Auto') === 'CORRECTED')
                    <span class="badge bg-warning text-dark fs-10">CORRECTED</span>
                  @endif
                </div>
              </td>
              <td><span class="badge-soft badge-soft-{{ $stTone }}">{{ $d->status }}</span></td>
              @if(auth()->user()->hasPermission('attendance.manage'))
                <td class="text-end">
                  <a href="{{ route('attendance.edit', $d->id) }}" class="tbl-action-btn edit" title="Edit / Correct Attendance">
                    <i class="bi bi-pencil"></i>
                  </a>
                </td>
              @endif
            </tr>
          @empty
            <tr><td colspan="10" class="text-center text-muted py-4">No attendance records found for {{ \Carbon\Carbon::parse($today)->format('d-m-Y') }}.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">Recent Sessions</div>
    <div class="table-responsive">
      <table class="table table-erp" id="recentSessionsTbl">
        <thead><tr><th>ID</th><th>Employee</th><th>Check In (IST)</th><th>Check Out (IST)</th><th>Duration</th><th>Source</th></tr></thead>
        <tbody>
          @forelse($sessions as $s)
            <tr>
              <td>#{{ $s->id }}</td>
              <td>{{ $s->first_name }} {{ $s->last_name }}</td>
              <td>{{ \Carbon\Carbon::parse($s->checked_in_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y h:i:s A') }}</td>
              <td>{{ $s->checked_out_at ? \Carbon\Carbon::parse($s->checked_out_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y h:i:s A') : 'Active' }}</td>
              <td class="fw-600 tabular-nums">{{ $fmtDuration($s->duration_minutes) }}</td>
              <td><span class="badge-soft badge-soft-secondary">{{ $s->source ?? 'Web' }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-3">Click Check In above to create your first live session.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
