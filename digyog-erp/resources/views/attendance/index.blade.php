@extends('layouts.app')
@section('title', 'Attendance Management')
@section('subtitle', 'Server-timestamped multi-session attendance (UTC stored, IST displayed). Net Hours = Gross − Break.')

@section('content')
  <div class="policy-banner mb-4"><i class="bi bi-shield-check text-primary fs-5"></i><div><strong>Enforced Rules:</strong> Overlapping sessions are strictly blocked • Breaks allowed only inside active sessions • Midnight-crossing shifts supported • Corrections require approval.</div></div>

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
    <div class="table-responsive"><table class="table table-erp"><thead><tr><th>Emp ID</th><th>Name</th><th>Department</th><th>Gross (min)</th><th>Break (min)</th><th>Net (min)</th><th>Status</th></tr></thead><tbody>
      @foreach($daily as $d)<tr><td class="fw-600">{{ $d->employee_code }}</td><td>{{ $d->first_name }} {{ $d->last_name }}</td><td>{{ $d->dept_name }}</td><td>{{ $d->gross_minutes }}</td><td>{{ $d->break_minutes }}</td><td class="fw-600">{{ $d->net_minutes }}</td><td><span class="badge-soft badge-soft-{{ $d->status === 'Late' ? 'warning' : 'success' }}">{{ $d->status }}</span></td></tr>@endforeach
    </tbody></table></div>
  </div>

  <div class="card"><div class="card-header">Recent Sessions</div>
    <div class="table-responsive"><table class="table table-erp"><thead><tr><th>ID</th><th>Employee</th><th>Check In (IST)</th><th>Check Out (IST)</th><th>Duration (min)</th></tr></thead><tbody>
      @forelse($sessions as $s)<tr><td>#{{ $s->id }}</td><td>{{ $s->first_name }} {{ $s->last_name }}</td><td>{{ \Carbon\Carbon::parse($s->checked_in_at)->setTimezone('Asia/Kolkata')->format('d-m-Y H:i:s') }}</td><td>{{ $s->checked_out_at ? \Carbon\Carbon::parse($s->checked_out_at)->setTimezone('Asia/Kolkata')->format('d-m-Y H:i:s') : 'Active' }}</td><td>{{ $s->duration_minutes }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-3">Click Check In above to create your first live session.</td></tr>@endforelse
    </tbody></table></div>
  </div>
@endsection
