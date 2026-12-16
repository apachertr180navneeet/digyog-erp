@extends('layouts.app')
@section('title', 'Attendance Request #' . $req->id)
@section('subtitle', ($req->employee->first_name ?? '') . ' ' . ($req->employee->last_name ?? '') . ' • ' . \Carbon\Carbon::parse($req->attendance_date)->format('d-m-Y'))

@section('actions')
  <a href="{{ route('attendance.requests.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Requests
  </a>
@endsection

@section('content')
  @include('attendance._nav')

  @if($isLocked)
    <div class="alert alert-danger border-0 shadow-sm mb-4">
      <i class="bi bi-lock-fill me-2"></i>Payroll for {{ \Carbon\Carbon::parse($req->attendance_date)->format('F Y') }} is locked. Approval is disabled.
    </div>
  @endif

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span class="fw-bold">Request Details</span>
          @php $tone = $req->status === 'Approved' ? 'success' : ($req->status === 'Rejected' ? 'danger' : 'warning'); @endphp
          <span class="badge-soft badge-soft-{{ $tone }}">{{ $req->status }}</span>
        </div>
        <div class="card-body p-4">
          <div class="row g-3 fs-13">
            <div class="col-md-6"><strong>Employee:</strong> {{ $req->employee->first_name ?? '' }} {{ $req->employee->last_name ?? '' }} ({{ $req->employee->employee_code ?? '' }})</div>
            <div class="col-md-6"><strong>Attendance Date:</strong> {{ \Carbon\Carbon::parse($req->attendance_date)->format('d-m-Y') }}</div>
            <div class="col-md-6"><strong>Scenario:</strong> {{ $req->issue_type }}</div>
            <div class="col-md-6"><strong>Requested Status:</strong> {{ $req->requested_status ?? 'Present' }}</div>
            <div class="col-md-4"><strong>Check-In (IST):</strong> {{ $req->requested_check_in ? \Carbon\Carbon::parse($req->requested_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</div>
            <div class="col-md-4"><strong>Check-Out (IST):</strong> {{ $req->requested_check_out ? \Carbon\Carbon::parse($req->requested_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</div>
            <div class="col-md-4"><strong>Break:</strong> {{ $req->requested_break_minutes ?? 0 }} min</div>
            <div class="col-12">
              <strong>Employee Reason:</strong>
              <div class="p-3 mt-1 rounded border bg-light-subtle">{{ $req->reason }}</div>
            </div>
            @if($req->reviewed_by)
              <div class="col-12 border-top pt-3">
                <strong>Reviewed By:</strong> {{ $req->reviewer->name ?? 'Admin' }}
                @if($req->reviewed_at) • {{ \Carbon\Carbon::parse($req->reviewed_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') }} @endif
                @if($req->review_comment)
                  <div class="text-muted mt-1">Comment: {{ $req->review_comment }}</div>
                @endif
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header fw-bold">Current Recorded Attendance</div>
        <div class="card-body fs-13">
          @if($existingDay)
            <div><strong>Status:</strong> {{ $existingDay->status }} ({{ $existingDay->entry_type }})</div>
            <div><strong>Net Minutes:</strong> {{ $existingDay->net_minutes }} min</div>
          @else
            <div class="text-muted">No attendance recorded yet for this date.</div>
          @endif
        </div>
      </div>

      @if($req->status === 'Pending' && auth()->user()->hasPermission('attendance.approve') && !$isLocked)
        <div class="card border-0 shadow-sm">
          <div class="card-header fw-bold">Review &amp; Decision</div>
          <div class="card-body d-flex flex-column gap-3">
            <form method="POST" action="{{ route('attendance.requests.approve', $req->id) }}">
              @csrf
              <label class="form-label fs-12">Approval Note (Optional)</label>
              <input type="text" name="review_comment" class="form-control form-control-sm mb-2" placeholder="Optional note...">
              <button type="submit" class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Approve &amp; Update Attendance</button>
            </form>
            <hr class="my-1">
            <form method="POST" action="{{ route('attendance.requests.reject', $req->id) }}">
              @csrf
              <label class="form-label fs-12 required">Rejection Reason</label>
              <input type="text" name="review_comment" class="form-control form-control-sm mb-2" placeholder="Provide reason for rejection..." required>
              <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Reject Request</button>
            </form>
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection
