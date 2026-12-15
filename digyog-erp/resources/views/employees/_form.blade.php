@php $emp = $employee ?? null; @endphp

<div class="row g-4">
  <!-- Left Main Form Column -->
  <div class="col-lg-8 d-flex flex-column gap-4">
    <!-- Personal Information -->
    <div class="card">
      <div class="card-header fw-bold"><i class="bi bi-person-vcard text-primary me-2"></i>Personal Information</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label required" for="employee_code">Employee Code</label>
            <input type="text" id="employee_code" name="employee_code" class="form-control" value="{{ old('employee_code', $emp->employee_code ?? ($nextCode ?? 'DYG-001')) }}" placeholder="DYG-001" required>
          </div>
          <div class="col-md-4">
            <label class="form-label required" for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" class="form-control" value="{{ old('first_name', $emp->first_name ?? '') }}" placeholder="e.g. Aarav" required>
          </div>
          <div class="col-md-4">
            <label class="form-label required" for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" class="form-control" value="{{ old('last_name', $emp->last_name ?? '') }}" placeholder="e.g. Sharma" required>
          </div>
          <div class="col-md-6">
            <label class="form-label required" for="email">Work Email Address</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $emp->email ?? '') }}" placeholder="name@digyog.in" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="phone">Phone Number</label>
            <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $emp->phone ?? '') }}" placeholder="+91 98XXX XXXXX">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="date_of_birth">Date of Birth</label>
            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', $emp->date_of_birth ?? '') }}">
          </div>
          <div class="col-md-4">
            <label class="form-label" for="gender">Gender</label>
            <select id="gender" name="gender" class="form-select">
              <option value="">Select gender</option>
              @foreach(['Male', 'Female', 'Other', 'Prefer not to say'] as $g)
                <option value="{{ $g }}" @selected(old('gender', $emp->gender ?? '') === $g)>{{ $g }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="emergency_contact">Emergency Contact</label>
            <input type="text" id="emergency_contact" name="emergency_contact" class="form-control" value="{{ old('emergency_contact', $emp->emergency_contact ?? '') }}" placeholder="+91 98XXX XXXXX">
          </div>
          <div class="col-12">
            <label class="form-label" for="address">Residential Address</label>
            <textarea id="address" name="address" class="form-control" rows="2" placeholder="Street, City, State, PIN">{{ old('address', $emp->address ?? '') }}</textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- Employment & Role -->
    <div class="card">
      <div class="card-header fw-bold"><i class="bi bi-briefcase text-primary me-2"></i>Employment &amp; Organization</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label required" for="joining_date">Joining Date</label>
            <input type="date" id="joining_date" name="joining_date" class="form-control" value="{{ old('joining_date', $emp->joining_date ?? now()->toDateString()) }}" required>
          </div>
          <div class="col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0" for="department_id">Department</label>
              <a href="{{ route('departments.index') }}" class="fs-11 fw-600">+ Manage</a>
            </div>
            <select id="department_id" name="department_id" class="form-select">
              <option value="">Select department</option>
              @foreach($departments as $d)
                <option value="{{ $d->id }}" @selected(old('department_id', $emp->department_id ?? '') == $d->id)>{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0" for="designation_id">Designation</label>
              <a href="{{ route('designations.index') }}" class="fs-11 fw-600">+ Manage</a>
            </div>
            <select id="designation_id" name="designation_id" class="form-select">
              <option value="">Select designation</option>
              @foreach($designations as $d)
                <option value="{{ $d->id }}" @selected(old('designation_id', $emp->designation_id ?? '') == $d->id)>{{ $d->title }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="manager_id">Reporting Manager</label>
            <select id="manager_id" name="manager_id" class="form-select">
              <option value="">None</option>
              @foreach($managers as $m)
                <option value="{{ $m->id }}" @selected(old('manager_id', $emp->manager_id ?? '') == $m->id)>{{ $m->first_name }} {{ $m->last_name }} ({{ $m->employee_code }})</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="employment_type">Employment Type</label>
            <select id="employment_type" name="employment_type" class="form-select">
              @foreach(['Full-Time', 'Contract', 'Intern', 'Probation'] as $t)
                <option value="{{ $t }}" @selected(old('employment_type', $emp->employment_type ?? 'Full-Time') === $t)>{{ $t }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label required" for="status">Status</label>
            <select id="status" name="status" class="form-select" required>
              @foreach(['Active', 'On Leave', 'Probation', 'Inactive'] as $st)
                <option value="{{ $st }}" @selected(old('status', $emp->status ?? 'Active') === $st)>{{ $st }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="skills">Primary Skills</label>
            <input type="text" id="skills" name="skills" class="form-control" value="{{ old('skills', $emp->skills ?? '') }}" placeholder="Laravel, PHP, MySQL, React, Bootstrap 5">
            <div class="form-text fs-11">Separate multiple skills with commas.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Right Side Column: Preview, Role & Salary -->
  <div class="col-lg-4 d-flex flex-column gap-4">
    <!-- Live Profile Preview Card -->
    <div class="card">
      <div class="card-body text-center py-4">
        <div class="avatar avatar-xl mx-auto mb-3" id="empAvatarPreview" style="background:{{ $emp->avatar_color ?? '#2563EB' }};">
          {{ $emp ? strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) : 'EM' }}
        </div>
        <h6 class="fw-bold mb-1" id="empNamePreview">{{ $emp ? $emp->first_name . ' ' . $emp->last_name : 'New Employee' }}</h6>
        <div class="fs-12 text-muted mb-2" id="empEmailPreview">{{ $emp->email ?? 'name@digyog.in' }}</div>
        <span class="badge-soft badge-soft-primary">{{ $emp->employee_code ?? ($nextCode ?? 'DYG-001') }}</span>
      </div>
    </div>

    <!-- System Role & Compensation -->
    <div class="card">
      <div class="card-header fw-bold"><i class="bi bi-cash-stack text-primary me-2"></i>Access &amp; Compensation</div>
      <div class="card-body d-flex flex-column gap-3">
        <div>
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label mb-0" for="role_id">System Role</label>
            <a href="{{ route('roles.index') }}" class="fs-11 fw-600">+ Manage</a>
          </div>
          <select id="role_id" name="role_id" class="form-select">
            @foreach($roles as $r)
              <option value="{{ $r->id }}" @selected(old('role_id', $emp->role_id ?? null) == $r->id || (!$emp && !old('role_id') && $r->slug === 'employee'))>{{ $r->name }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label class="form-label" for="password">{{ $emp ? 'New Login Password (Optional)' : 'Login Password' }}</label>
          <input type="password" id="password" name="password" class="form-control" placeholder="{{ $emp ? 'Leave blank to keep current' : 'Min 6 chars (blank = password)' }}" autocomplete="new-password">
        </div>
        <div>
          <label class="form-label" for="password_confirmation">Confirm Password</label>
          <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Re-enter password" autocomplete="new-password">
        </div>
        <div>
          <label class="form-label required" for="monthly_salary">Monthly Salary Reference (INR ₹)</label>
          <div class="input-group">
            <span class="input-group-text">₹</span>
            <input type="number" step="0.01" min="0" id="monthly_salary" name="monthly_salary" class="form-control tabular-nums" value="{{ old('monthly_salary', $emp->monthly_salary ?? '') }}" placeholder="75000" required>
          </div>
          <div class="form-text fs-11">Used with configured payroll divisor for <strong>Attendance-Based Salary</strong>.</div>
        </div>
        <div class="policy-banner fs-12 mb-0">
          <i class="bi bi-box-arrow-in-right text-primary"></i>
          <span>Employee can sign in with their <strong>Work Email</strong> to mark <strong>Attendance</strong>, view assigned <strong>Tasks</strong>, apply <strong>Leaves</strong> &amp; submit <strong>Daily Reports</strong>.</span>
        </div>
      </div>
    </div>

    <!-- Save Actions -->
    <div class="card">
      <div class="card-body d-flex flex-column gap-2">
        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-check2-circle me-1"></i>{{ $emp ? 'Update Employee' : 'Save Employee' }}
        </button>
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary w-100">Cancel</a>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
  (function () {
    const fn = document.getElementById('first_name');
    const ln = document.getElementById('last_name');
    const em = document.getElementById('email');
    const av = document.getElementById('empAvatarPreview');
    const nm = document.getElementById('empNamePreview');
    const ep = document.getElementById('empEmailPreview');
    function sync() {
      const f = (fn?.value || '').trim();
      const l = (ln?.value || '').trim();
      const full = (f + ' ' + l).trim();
      if (nm) nm.textContent = full || 'New Employee';
      if (av) av.textContent = ((f[0] || '') + (l[0] || '')).toUpperCase() || 'EM';
      if (ep) ep.textContent = (em?.value || '').trim() || 'name@digyog.in';
    }
    [fn, ln, em].forEach(el => el?.addEventListener('input', sync));
  })();
</script>
@endpush
