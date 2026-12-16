@extends('layouts.app')
@section('title', 'Attendance Management')
@section('subtitle', 'Server-timestamped multi-session attendance (UTC stored, IST displayed). Net Hours = Gross − Break.')

@section('actions')
  @if(auth()->user()->hasRole('admin'))
    <a href="{{ route('attendance.settings') }}" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-sliders me-1"></i>Attendance Settings
    </a>
  @endif
@endsection

@section('content')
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
    </div>
  </div></div>
  @endif

  <div class="card mb-4"><div class="card-header">Daily Attendance — {{ \Carbon\Carbon::parse($today)->format('d-m-Y') }}</div>
    <div class="table-responsive"><table class="table table-erp"><thead><tr><th>Emp ID</th><th>Name</th><th>Department</th><th>Gross (hrs)</th><th>Break (hrs)</th><th>Net (hrs)</th><th>Status</th></tr></thead><tbody>
      @foreach($daily as $d)<tr><td class="fw-600">{{ $d->employee_code }}</td><td>{{ $d->first_name }} {{ $d->last_name }}</td><td>{{ $d->dept_name }}</td><td class="tabular-nums">{{ $fmtDuration($d->gross_minutes) }}</td><td class="tabular-nums">{{ $fmtDuration($d->break_minutes) }}</td><td class="fw-600 tabular-nums">{{ $fmtDuration($d->net_minutes) }}</td><td><span class="badge-soft badge-soft-{{ $d->status === 'Late' ? 'warning' : 'success' }}">{{ $d->status }}</span></td></tr>@endforeach
    </tbody></table></div>
  </div>

  <div class="card"><div class="card-header">Recent Sessions</div>
    <div class="table-responsive"><table class="table table-erp"><thead><tr><th>ID</th><th>Employee</th><th>Check In (IST)</th><th>Check Out (IST)</th><th>Duration (hrs)</th></tr></thead><tbody>
      @forelse($sessions as $s)<tr><td>#{{ $s->id }}</td><td>{{ $s->first_name }} {{ $s->last_name }}</td><td>{{ \Carbon\Carbon::parse($s->checked_in_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i:s A') }}</td><td>{{ $s->checked_out_at ? \Carbon\Carbon::parse($s->checked_out_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i:s A') : 'Active' }}</td><td class="fw-600 tabular-nums">{{ $fmtDuration($s->duration_minutes) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-3">Click Check In above to create your first live session.</td></tr>@endforelse
    </tbody></table></div>
  </div>
@endsection
