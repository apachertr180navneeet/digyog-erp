@extends('layouts.app')
@section('title', 'Attendance Settings')
@section('subtitle', 'Admin-only shift policy configuration — updates apply immediately across the ERP.')

@section('actions')
  <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Attendance
  </a>
@endsection

@section('content')
  @php
    $startFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['shift_start'])->format('h:i A');
    $halfFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['half_day_after'])->format('h:i A');
    $endFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['shift_end'])->format('h:i A');
    $logoutFmt = \Carbon\Carbon::createFromFormat('H:i', $policy['auto_logout_time'])->format('h:i A');
  @endphp

  <!-- Live Policy Preview Banner -->
  <div class="policy-banner mb-4">
    <i class="bi bi-shield-check text-primary fs-5"></i>
    <div>
      <strong>Active Shift Policy (Admin Managed):</strong>
      Check-In <strong>{{ $startFmt }} IST</strong> •
      Grace <strong>{{ $policy['grace_minutes'] }} min</strong> •
      Half Day if Check-In <strong>≥ {{ $halfFmt }} (+{{ $policy['half_day_after_hours'] }}h)</strong> or Net &lt; {{ $policy['full_day_hours'] }}h •
      Shift End <strong>{{ $endFmt }} IST ({{ $policy['full_day_hours'] }} hrs)</strong> •
      Auto Check-Out &amp; Logout at <strong>{{ $logoutFmt }} IST</strong>.
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Configure Attendance &amp; Shift Rules</div>
        <div class="card-body p-4">
          <form method="POST" action="{{ route('attendance.settings.save') }}" class="row g-3">
            @csrf
            <div class="col-md-4">
              <label class="form-label required" for="att_shift_start">Shift Start (Check-In Time)</label>
              <input type="time" id="att_shift_start" name="att_shift_start" class="form-control" value="{{ old('att_shift_start', $policy['shift_start']) }}" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="att_grace_minutes">Late Grace Period (Minutes)</label>
              <input type="number" id="att_grace_minutes" name="att_grace_minutes" min="0" max="120" class="form-control" value="{{ old('att_grace_minutes', $policy['grace_minutes']) }}" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="att_half_day_after_hours">Half-Day After (+ Hours)</label>
              <input type="number" step="0.5" min="0.5" max="8" id="att_half_day_after_hours" name="att_half_day_after_hours" class="form-control" value="{{ old('att_half_day_after_hours', $policy['half_day_after_hours']) }}" required>
              <div class="form-text fs-11">Currently: Check-in ≥ <strong>{{ $halfFmt }}</strong> = Half Day</div>
            </div>

            <div class="col-md-4">
              <label class="form-label required" for="att_shift_end">Shift End Time</label>
              <input type="time" id="att_shift_end" name="att_shift_end" class="form-control" value="{{ old('att_shift_end', $policy['shift_end']) }}" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="att_full_day_hours">Full-Day Target (Hours)</label>
              <input type="number" step="0.5" min="1" max="16" id="att_full_day_hours" name="att_full_day_hours" class="form-control" value="{{ old('att_full_day_hours', $policy['full_day_hours']) }}" required>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="att_half_day_min_hours">Half-Day Min Hours</label>
              <input type="number" step="0.5" min="0.5" max="12" id="att_half_day_min_hours" name="att_half_day_min_hours" class="form-control" value="{{ old('att_half_day_min_hours', $policy['half_day_min_hours']) }}" required>
            </div>

            <div class="col-md-6">
              <label class="form-label required" for="att_auto_logout_time">Daily Auto Check-Out &amp; Logout Time (IST)</label>
              <input type="time" id="att_auto_logout_time" name="att_auto_logout_time" class="form-control" value="{{ old('att_auto_logout_time', $policy['auto_logout_time']) }}" required>
              <div class="form-text fs-11">All open sessions &amp; active breaks close automatically at this time.</div>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 pt-3 border-top">
              <a href="{{ route('attendance.index') }}" class="btn btn-outline-secondary">Cancel</a>
              <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Attendance Settings</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header fw-bold"><i class="bi bi-info-circle text-primary me-2"></i>How Rules Apply</div>
        <div class="card-body fs-13 d-flex flex-column gap-2 text-muted">
          <div><i class="bi bi-lock-fill text-primary me-2"></i><strong>Admin Only:</strong> No other role can access or change these settings.</div>
          <div><i class="bi bi-clock text-success me-2"></i><strong>Net Working Hours:</strong> Attendance duration minus total break duration.</div>
          <div><i class="bi bi-alarm text-warning me-2"></i><strong>Late Arrival:</strong> Check-in after Shift Start + Grace Period.</div>
          <div><i class="bi bi-power text-danger me-2"></i><strong>Auto Logout:</strong> Runs daily at configured time (IST).</div>
        </div>
      </div>
    </div>
  </div>
@endsection
