@extends('layouts.app')
@section('title', 'Add Manual Attendance')
@section('subtitle', 'Record manual attendance for missed check-in/out, remote work, or connectivity issues.')

@section('actions')
  <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Attendance
  </a>
@endsection

@section('content')
  @include('attendance._nav')

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold"><i class="bi bi-calendar-plus text-primary me-2"></i>Manual Attendance Entry</div>
        <div class="card-body p-4">
          <form method="POST" action="{{ route('attendance.manual.store') }}" id="manualAttForm" class="row g-3">
            @csrf
            <div class="col-md-6">
              <label class="form-label required">Employee</label>
              <select name="employee_id" class="form-select" required>
                <option value="">Select Employee...</option>
                @foreach($employees as $emp)
                  <option value="{{ $emp->id }}" @selected(old('employee_id', $prefillEmployee) == $emp->id)>
                    {{ $emp->first_name }} {{ $emp->last_name }} ({{ $emp->employee_code }})
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Attendance Date</label>
              <input type="date" name="attendance_date" class="form-control" value="{{ old('attendance_date', $prefillDate) }}" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Check-In Time (IST)</label>
              <input type="time" name="check_in_time" class="form-control" value="{{ old('check_in_time', '09:00') }}">
            </div>
            <div class="col-md-4">
              <label class="form-label">Check-Out Time (IST)</label>
              <input type="time" name="check_out_time" class="form-control" value="{{ old('check_out_time', '18:00') }}">
            </div>
            <div class="col-md-4">
              <label class="form-label">Break Duration (Minutes)</label>
              <input type="number" name="break_minutes" class="form-control" min="0" max="720" value="{{ old('break_minutes', 0) }}">
            </div>

            <div class="col-md-6">
              <label class="form-label required">Attendance Status</label>
              <select name="status" class="form-select" required>
                @foreach($statuses as $st)
                  <option value="{{ $st }}" @selected(old('status', 'Present') === $st)>{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Source</label>
              <select name="source" class="form-select">
                @foreach(['Manual', 'Mobile App', 'Web'] as $src)
                  <option value="{{ $src }}" @selected(old('source', 'Manual') === $src)>{{ $src }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="allow_overnight" value="1" id="allowOvernight" @checked(old('allow_overnight'))>
                <label class="form-check-label fs-13" for="allowOvernight">
                  Overnight shift (Check-Out is on the next calendar day)
                </label>
              </div>
            </div>

            <div class="col-12">
              <label class="form-label mb-1">Quick Scenario Preset (Optional)</label>
              <div class="d-flex flex-wrap gap-1 mb-2">
                @foreach($scenarios as $label => $desc)
                  <button type="button" class="btn btn-sm btn-outline-secondary scenario-chip fs-11" data-reason="{{ $desc }}">{{ $label }}</button>
                @endforeach
              </div>
              <label class="form-label required">Reason / Remarks</label>
              <textarea name="reason" id="manualReason" class="form-control" rows="3" placeholder="Explain why this manual attendance is being recorded..." required>{{ old('reason') }}</textarea>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-2">
              <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary" id="saveManualBtn"><i class="bi bi-check-lg me-1"></i>Save Manual Attendance</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header fw-bold"><i class="bi bi-shield-check text-success me-2"></i>Validation &amp; Rules</div>
        <div class="card-body fs-13 d-flex flex-column gap-2">
          <div><span class="badge bg-primary me-1">MANUAL ENTRY</span> label is automatically tagged on new manual records.</div>
          <div><i class="bi bi-check2-circle text-success me-1"></i>Duplicate attendance for the same employee and date is prevented.</div>
          <div><i class="bi bi-check2-circle text-success me-1"></i>Check-Out must be later than Check-In (unless Overnight Shift is checked).</div>
          <div><i class="bi bi-check2-circle text-success me-1"></i>Every entry is permanently logged in the Attendance Audit History.</div>
          <div><i class="bi bi-check2-circle text-success me-1"></i>Finalized (Locked) payroll months cannot be modified.</div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  document.querySelectorAll('.scenario-chip').forEach(btn => {
    btn.addEventListener('click', () => {
      const box = document.getElementById('manualReason');
      if (box) box.value = btn.dataset.reason || '';
    });
  });

  document.getElementById('manualAttForm')?.addEventListener('submit', function (e) {
    const form = this;
    if (form.dataset.confirmed === '1') return;
    if (window.jQuery && jQuery(form).data('validator') && !jQuery(form).valid()) return;
    e.preventDefault();
    window.confirmAction({
      title: 'Save Manual Attendance?',
      text: 'This will create a MANUAL ENTRY attendance record and log it in the audit trail.',
      icon: 'question',
      confirmButtonText: 'Yes, Save',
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
