@php
  $pendingReqBadge = $pendingRequestsCount ?? \Illuminate\Support\Facades\DB::table('attendance_corrections')->where('status', 'Pending')->count();
@endphp
<div class="d-flex flex-wrap align-items-center gap-2 mb-4 p-2 rounded-3 border" style="background:var(--dyg-surface);">
  <a href="{{ route('attendance.index') }}" class="btn btn-sm {{ request()->routeIs('attendance.index') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
    <i class="bi bi-list-ul me-1"></i>Listing
  </a>
  @if(auth()->user()->hasPermission('attendance.manage'))
    <a href="{{ route('attendance.manual.create') }}" class="btn btn-sm {{ request()->routeIs('attendance.manual.create') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
      <i class="bi bi-plus-circle me-1"></i>Add Manual
    </a>
  @endif
  <a href="{{ route('attendance.calendar') }}" class="btn btn-sm {{ request()->routeIs('attendance.calendar') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
    <i class="bi bi-calendar3 me-1"></i>Calendar
  </a>
  <a href="{{ route('attendance.requests.index') }}" class="btn btn-sm {{ request()->routeIs('attendance.requests.*') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
    <i class="bi bi-inbox me-1"></i>Requests
    @if($pendingReqBadge > 0)
      <span class="badge rounded-pill bg-danger ms-1">{{ $pendingReqBadge }}</span>
    @endif
  </a>
  @if(auth()->user()->hasPermission('attendance.audit') || auth()->user()->hasPermission('attendance.manage'))
    <a href="{{ route('attendance.history') }}" class="btn btn-sm {{ request()->routeIs('attendance.history') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
      <i class="bi bi-clock-history me-1"></i>Modification History
    </a>
  @endif
  <a href="{{ route('attendance.monthly-report') }}" class="btn btn-sm {{ request()->routeIs('attendance.monthly-report') ? 'btn-primary' : 'btn-outline-secondary border-0' }}">
    <i class="bi bi-file-earmark-bar-graph me-1"></i>Monthly Report
  </a>
</div>
