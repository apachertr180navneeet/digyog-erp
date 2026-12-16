@extends('layouts.app')
@section('title', 'Edit Attendance — ' . ($day->employee->first_name ?? '') . ' ' . ($day->employee->last_name ?? ''))
@section('subtitle', 'Correct attendance timings, status, or break duration for ' . \Carbon\Carbon::parse($day->attendance_date)->format('d-m-Y') . '.')

@section('actions')
  <a href="{{ route('attendance.index', ['date' => $day->attendance_date]) }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Listing
  </a>
@endsection

@section('content')
  @include('attendance._nav')

  @if($isLocked)
    <div class="alert alert-danger border-0 shadow-sm mb-4">
      <i class="bi bi-lock-fill me-2"></i><strong>Payroll Locked:</strong> The payroll period for {{ \Carbon\Carbon::parse($day->attendance_date)->format('F Y') }} is finalized and locked. Changes are blocked.
    </div>
  @endif

  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span class="fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Correct Attendance Record</span>
          <span class="badge-soft badge-soft-info">{{ $day->employee->employee_code ?? '' }} • {{ \Carbon\Carbon::parse($day->attendance_date)->format('d-m-Y') }}</span>
        </div>
        <div class="card-body p-4">
          <form method="POST" action="{{ route('attendance.update', $day->id) }}" id="editAttForm" class="row g-3">
            @csrf @method('PUT')

            <div class="col-md-4">
              <label class="form-label">Check-In Time (IST)</label>
              <input type="time" name="check_in_time" class="form-control" value="{{ old('check_in_time', $checkInHm) }}" @disabled($isLocked)>
            </div>
            <div class="col-md-4">
              <label class="form-label">Check-Out Time (IST)</label>
              <input type="time" name="check_out_time" class="form-control" value="{{ old('check_out_time', $checkOutHm) }}" @disabled($isLocked)>
            </div>
            <div class="col-md-4">
              <label class="form-label">Break Duration (Minutes)</label>
              <input type="number" name="break_minutes" class="form-control" min="0" max="720" value="{{ old('break_minutes', $day->break_minutes) }}" @disabled($isLocked)>
            </div>

            <div class="col-md-6">
              <label class="form-label required">Status</label>
              <select name="status" class="form-select" required @disabled($isLocked)>
                @foreach($statuses as $st)
                  <option value="{{ $st }}" @selected(old('status', $day->status) === $st)>{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Source</label>
              <select name="source" class="form-select" @disabled($isLocked)>
                @foreach(['Manual', 'Web', 'Mobile App'] as $src)
                  <option value="{{ $src }}" @selected(old('source', $day->source) === $src)>{{ $src }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="allow_overnight" value="1" id="editAllowOvernight" @checked(old('allow_overnight', $day->crosses_midnight)) @disabled($isLocked)>
                <label class="form-check-label fs-13" for="editAllowOvernight">
                  Overnight shift (Check-Out is on the next calendar day)
                </label>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label mb-1">Correction Scenario (Optional)</label>
              <div class="d-flex flex-wrap gap-1 mb-2">
                @foreach($scenarios as $label => $desc)
                  <button type="button" class="btn btn-sm btn-outline-secondary scenario-chip fs-11" data-reason="{{ $desc }}">{{ $label }}</button>
                @endforeach
              </div>
              <label class="form-label required">Reason for Modification</label>
              <textarea name="reason" id="editReason" class="form-control" rows="3" placeholder="Required: explain why this attendance is being modified..." required @disabled($isLocked)>{{ old('reason') }}</textarea>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-2">
              <a href="{{ route('attendance.index', ['date' => $day->attendance_date]) }}" class="btn btn-outline-secondary">Cancel</a>
              @if(!$isLocked)
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Attendance</button>
              @endif
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold"><i class="bi bi-clock-history text-primary me-2"></i>Audit Trail for This Date</div>
        <div class="card-body p-3">
          @forelse($logs as $log)
            <div class="p-2 mb-2 rounded border fs-12">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="badge-soft badge-soft-primary">{{ $log->action_type }}</span>
                <span class="text-muted fs-11">{{ \Carbon\Carbon::parse($log->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</span>
              </div>
              <div><strong>Status:</strong> {{ $log->previous_status ?? 'None' }} → <strong>{{ $log->updated_status }}</strong></div>
              <div class="text-muted"><strong>By:</strong> {{ $log->updater->name ?? 'System' }} ({{ $log->source }})</div>
              <div class="mt-1"><em>"{{ $log->reason }}"</em></div>
            </div>
          @empty
            <div class="text-muted fs-13 text-center py-3">No modification history yet for this date.</div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('.scenario-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      const box = document.getElementById('editReason');
      if (box && !box.disabled) box.value = btn.dataset.reason || '';
    });
  });

  document.getElementById('editAttForm')?.addEventListener('submit', function (e) {
    const form = this;
    if (form.dataset.confirmed === '1') return;
    if (window.jQuery && jQuery(form).data('validator') && !jQuery(form).valid()) return;
    e.preventDefault();
    window.confirmAction({
      title: 'Confirm Attendance Correction?',
      text: 'This record will be marked CORRECTED and permanently logged in the audit trail.',
      icon: 'warning',
      confirmButtonText: 'Yes, Update',
      confirmButtonColor: '#2563EB'
    }).then(ok => {
      if (ok) {
        form.dataset.confirmed = '1';
        form.submit();
      }
    });
  });
</script>
@endpush
