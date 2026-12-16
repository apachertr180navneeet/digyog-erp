@extends('layouts.app')
@section('title', 'My Profile')
@section('subtitle', 'Manage your personal details, contact info, and account security.')

@section('content')
  @php
    $initials = collect(explode(' ', trim($user->name)))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
    if ($initials === '') $initials = 'U';
  @endphp

  <!-- Profile Cover Header Card -->
  <div class="card mb-4 overflow-hidden">
    <div style="height:96px;background:linear-gradient(125deg, #1E293B 0%, #1E3A8A 58%, #2563EB 100%);"></div>
    <div class="card-body pt-0 pb-3 px-4">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
          <div class="position-relative" style="margin-top:-42px;">
            <div class="avatar avatar-xl" style="background:#2563EB;border:4px solid var(--dyg-surface);box-shadow:0 8px 20px rgba(15,23,42,0.18);">
              {{ $initials }}
            </div>
            <span style="position:absolute;bottom:4px;right:4px;width:14px;height:14px;border-radius:50%;background:#16A34A;border:2.5px solid var(--dyg-surface);" title="Online"></span>
          </div>
          <div class="py-2">
            <h4 class="fw-bold mb-0">{{ $user->name }}</h4>
            <div class="text-muted fs-13">{{ $user->email }}</div>
            <div class="mt-2 d-flex flex-wrap gap-2">
              <span class="badge-soft badge-soft-primary"><i class="bi bi-shield-check"></i>{{ $user->roleName() }}</span>
              <span class="badge-soft badge-soft-success"><i class="bi bi-check-circle-fill"></i>Active</span>
              @if($employee)
                <span class="badge-soft badge-soft-secondary"><i class="bi bi-person-badge"></i>{{ $employee->employee_code }}</span>
              @endif
            </div>
          </div>
        </div>
        <div class="d-flex gap-2">
          <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <!-- Left Summary Column -->
    <div class="col-lg-4 d-flex flex-column gap-3">
      <div class="card">
        <div class="card-header fw-bold"><i class="bi bi-person-vcard text-primary me-2"></i>Account Overview</div>
        <div class="card-body d-flex flex-column gap-3 fs-13">
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Full Name</div>
            <div class="fw-600">{{ $user->name }}</div>
          </div>
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Email Address</div>
            <div class="fw-600">{{ $user->email }}</div>
          </div>
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Role</div>
            <div class="fw-600">{{ $user->roleName() }}</div>
          </div>
          @if($employee)
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Phone</div>
            <div class="fw-600">{{ $employee->phone ?? 'Not added' }}</div>
          </div>
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Joining Date</div>
            <div class="fw-600">{{ \Carbon\Carbon::parse($employee->joining_date)->format('d-m-Y') }}</div>
          </div>
          @endif
          <div>
            <div class="text-muted fs-11 text-uppercase fw-600">Last Login (IST)</div>
            <div class="fw-600">{{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') : 'Current Session' }}</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-bold"><i class="bi bi-lightning-charge text-primary me-2"></i>Quick Links</div>
        <div class="list-group list-group-flush fs-13">
          <a href="{{ route('attendance.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"><span><i class="bi bi-clock-history text-primary me-2"></i>My Attendance</span><i class="bi bi-chevron-right fs-11 text-muted"></i></a>
          <a href="{{ route('leaves.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"><span><i class="bi bi-calendar2-minus text-primary me-2"></i>Leave Requests</span><i class="bi bi-chevron-right fs-11 text-muted"></i></a>
          <a href="{{ route('settings.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"><span><i class="bi bi-gear text-primary me-2"></i>Company Settings</span><i class="bi bi-chevron-right fs-11 text-muted"></i></a>
        </div>
      </div>
    </div>

    <!-- Right Edit Profile & Security Tabs -->
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header pb-0 border-bottom-0">
          <ul class="nav erp-tabs mb-0" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active" id="edit-tab" data-bs-toggle="tab" data-bs-target="#tab-edit" type="button" role="tab">
                <i class="bi bi-pencil-square me-1"></i>Edit Profile
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#tab-security" type="button" role="tab">
                <i class="bi bi-shield-lock me-1"></i>Password &amp; Security
              </button>
            </li>
          </ul>
        </div>
        <div class="card-body">
          <div class="tab-content">
            <!-- Edit Profile Form -->
            <div class="tab-pane fade show active" id="tab-edit" role="tabpanel">
              <form method="POST" action="{{ route('profile.update') }}" class="row g-3">
                @csrf
                <div class="col-12">
                  <div class="form-section-title"><i class="bi bi-person text-primary"></i>Personal Information</div>
                </div>
                <div class="col-md-6">
                  <label class="form-label required" for="p-name">Full Name</label>
                  <input type="text" id="p-name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label required" for="p-email">Work Email Address</label>
                  <input type="email" id="p-email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="p-phone">Phone Number</label>
                  <input type="text" id="p-phone" name="phone" class="form-control" value="{{ old('phone', $employee->phone ?? '') }}" placeholder="+91 98XXX XXXXX">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="p-emg">Emergency Contact</label>
                  <input type="text" id="p-emg" name="emergency_contact" class="form-control" value="{{ old('emergency_contact', $employee->emergency_contact ?? '') }}" placeholder="+91 98XXX XXXXX">
                </div>
                <div class="col-12">
                  <label class="form-label" for="p-addr">Address</label>
                  <textarea id="p-addr" name="address" class="form-control" rows="2" placeholder="City, State, PIN">{{ old('address', $employee->address ?? '') }}</textarea>
                </div>
                <div class="col-12">
                  <label class="form-label" for="p-skills">Skills</label>
                  <input type="text" id="p-skills" name="skills" class="form-control" value="{{ old('skills', $employee->skills ?? '') }}" placeholder="Laravel, PHP, MySQL, Bootstrap 5">
                </div>
                @if(!$employee)
                  <div class="col-12">
                    <div class="policy-banner">
                      <i class="bi bi-info-circle text-primary"></i>
                      <span>Name &amp; email update immediately on your login account. Phone, address, and skills save automatically once an employee record is linked.</span>
                    </div>
                  </div>
                @endif
                <div class="col-12 d-flex justify-content-end gap-2 pt-3 border-top">
                  <button type="reset" class="btn btn-outline-secondary">Reset</button>
                  <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Changes</button>
                </div>
              </form>
            </div>

            <!-- Change Password Form -->
            <div class="tab-pane fade" id="tab-security" role="tabpanel">
              <form method="POST" action="{{ route('profile.password') }}" class="row g-3">
                @csrf
                <div class="col-12">
                  <div class="form-section-title"><i class="bi bi-key text-primary"></i>Change Password</div>
                </div>
                <div class="col-12">
                  <label class="form-label required" for="cur-pw">Current Password</label>
                  <input type="password" id="cur-pw" name="current_password" class="form-control" placeholder="Enter current password" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label required" for="new-pw">New Password</label>
                  <input type="password" id="new-pw" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label required" for="cnf-pw">Confirm New Password</label>
                  <input type="password" id="cnf-pw" name="password_confirmation" class="form-control" placeholder="Re-enter new password" required>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 pt-3 border-top">
                  <button type="submit" class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Update Password</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  @if($employee)
    <div class="mt-4">
      @include('attendance._calendar_widget', [
        'calMonth' => $calMonth,
        'calYear' => $calYear,
        'calRecords' => $calRecords,
        'calEmployeeId' => $employee->id,
        'calRoute' => route('profile.index'),
      ])
    </div>
  @endif
@endsection
