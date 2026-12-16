@extends('layouts.app')
@section('title', 'Attendance Requests')
@section('subtitle', 'Submit missed attendance requests or review pending employee corrections.')

@section('actions')
  @if($emp)
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#submitAttReqModal">
      <i class="bi bi-plus-lg me-1"></i>Submit Missed Attendance Request
    </button>
  @endif
@endsection

@section('content')
  @include('attendance._nav')

  <div class="card border-0 shadow-sm">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group btn-group-sm">
          @foreach(['Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected', 'all' => 'All'] as $key => $lbl)
            <a href="{{ route('attendance.requests.index', ['status' => $key]) }}"
               class="btn {{ $statusFilter === $key ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $lbl }}</a>
          @endforeach
        </div>
      </div>
      <span class="badge-soft badge-soft-primary">{{ $requests->count() }} Request(s)</span>
    </div>

    <div class="table-responsive">
      <table class="table table-erp" id="attRequestsTbl">
        <thead>
          <tr>
            <th>#</th>
            <th>Employee</th>
            <th>Date</th>
            <th>Scenario</th>
            <th>Requested Timings (IST)</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($requests as $idx => $r)
            @php
              $tone = $r->status === 'Approved' ? 'success' : ($r->status === 'Rejected' ? 'danger' : 'warning');
            @endphp
            <tr>
              <td class="text-muted fw-600">{{ $idx + 1 }}</td>
              <td>
                <div class="fw-600">{{ $r->employee->first_name ?? '' }} {{ $r->employee->last_name ?? '' }}</div>
                <div class="fs-11 text-muted">{{ $r->employee->employee_code ?? '' }}</div>
              </td>
              <td class="tabular-nums fw-600">{{ \Carbon\Carbon::parse($r->attendance_date)->format('d-m-Y') }}</td>
              <td>
                <div class="fw-600 fs-13">{{ $r->issue_type }}</div>
                <div class="fs-11 text-muted">{{ \Illuminate\Support\Str::limit($r->reason, 45) }}</div>
              </td>
              <td class="fs-12 tabular-nums">
                <div>In: <strong>{{ $r->requested_check_in ? \Carbon\Carbon::parse($r->requested_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</strong></div>
                <div>Out: <strong>{{ $r->requested_check_out ? \Carbon\Carbon::parse($r->requested_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}</strong></div>
              </td>
              <td><span class="badge-soft badge-soft-{{ $tone }}">{{ $r->status }}</span></td>
              <td class="text-end">
                <a href="{{ route('attendance.requests.show', $r->id) }}" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-eye me-1"></i>Details
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No attendance requests found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($emp)
  <div class="modal fade" id="submitAttReqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('attendance.requests.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-envelope-plus text-primary"></i>Submit Missed Attendance Request</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-6">
              <label class="form-label required">Attendance Date</label>
              <input type="date" name="attendance_date" class="form-control" value="{{ now()->setTimezone('Asia/Kolkata')->toDateString() }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Scenario</label>
              <select name="issue_type" class="form-select" required>
                @foreach(array_keys($scenarios) as $sc)
                  <option value="{{ $sc }}">{{ $sc }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Check-In (IST)</label>
              <input type="time" name="requested_check_in_time" class="form-control" value="09:00">
            </div>
            <div class="col-md-4">
              <label class="form-label">Check-Out (IST)</label>
              <input type="time" name="requested_check_out_time" class="form-control" value="18:00">
            </div>
            <div class="col-md-4">
              <label class="form-label">Break (Min)</label>
              <input type="number" name="requested_break_minutes" class="form-control" min="0" max="720" value="0">
            </div>
            <div class="col-12">
              <label class="form-label">Requested Status</label>
              <select name="requested_status" class="form-select">
                @foreach($statuses as $st)
                  <option value="{{ $st }}" @selected($st === 'Present')>{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label required">Reason</label>
              <textarea name="reason" class="form-control" rows="3" placeholder="Explain why attendance was missed or needs correction..." required></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Submit Request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
@endsection
