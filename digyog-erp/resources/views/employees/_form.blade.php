@php $emp = $employee ?? null; @endphp

<style>
  .emp-step-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    background: var(--dyg-surface);
    border: 1px solid var(--dyg-border);
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: var(--dyg-shadow-sm);
  }
  .emp-step-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--dyg-text-secondary);
    padding: 5px 12px 5px 6px;
    border-radius: 99px;
    background: var(--dyg-surface-alt);
    border: 1px solid var(--dyg-border);
  }
  .emp-step-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: var(--dyg-primary);
    color: #FFFFFF;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .section-card-head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid var(--dyg-border);
    background: var(--dyg-surface-alt);
  }
  .section-icon-chip {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: var(--dyg-primary-soft);
    color: var(--dyg-primary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
  }
  .sticky-side {
    position: sticky;
    top: 84px;
  }
  .id-card-banner {
    height: 76px;
    background: linear-gradient(135deg, #1E293B 0%, #1E3A8A 55%, #2563EB 100%);
  }
  .pw-field-wrap { position: relative; }
  .pw-field-wrap .form-control { padding-right: 40px; }
  .pw-eye-btn {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--dyg-text-muted);
    width: 30px;
    height: 30px;
    border-radius: 7px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
  }
  .pw-eye-btn:hover { color: var(--dyg-primary); background: var(--dyg-primary-soft); }
  .form-control, .form-select { min-height: 42px; }
</style>

<!-- Compact Visual Orientation Strip -->
<div class="emp-step-bar">
  <span class="emp-step-chip"><span class="emp-step-num">1</span>Identity &amp; Contact</span>
  <i class="bi bi-chevron-right text-muted fs-11 d-none d-sm-inline"></i>
  <span class="emp-step-chip"><span class="emp-step-num">2</span>Organization &amp; Skills</span>
  <i class="bi bi-chevron-right text-muted fs-11 d-none d-sm-inline"></i>
  <span class="emp-step-chip"><span class="emp-step-num">3</span>Login &amp; Compensation</span>
  <span class="ms-auto fs-12 text-muted d-none d-md-inline"><span class="text-danger">*</span> Required fields</span>
</div>

<div class="row g-4">
  <!-- LEFT: Main Form Sections -->
  <div class="col-lg-8 d-flex flex-column gap-4">
    <!-- Section 1: Identity & Contact -->
    <div class="card">
      <div class="section-card-head">
        <span class="section-icon-chip"><i class="bi bi-person-vcard"></i></span>
        <div>
          <div class="fw-bold fs-14" style="line-height:1.2;">Identity &amp; Contact Information</div>
          <div class="fs-12 text-muted">Core personal details and employee contact info.</div>
        </div>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label required" for="employee_code">Employee Code</label>
            <input type="text" id="employee_code" name="employee_code" class="form-control fw-600" value="{{ old('employee_code', $emp->employee_code ?? ($nextCode ?? 'DYG-001')) }}" placeholder="DYG-001" required>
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
            <label class="form-label required" for="email">Work Email (Login ID)</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-envelope text-muted"></i></span>
              <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $emp->email ?? '') }}" placeholder="name@digyog.in" required>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="phone">Phone Number</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-telephone text-muted"></i></span>
              <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $emp->phone ?? '') }}" placeholder="+91 98XXX XXXXX">
            </div>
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
            <textarea id="address" name="address" class="form-control" rows="2" placeholder="Street, City, State, PIN code">{{ old('address', $emp->address ?? '') }}</textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="image">Profile Photo</label>
            <div class="d-flex align-items-center gap-3">
              @if(!empty($emp->image_path))
                <img src="{{ asset($emp->image_path) }}" alt="Employee Photo" class="rounded-circle border" style="width:52px;height:52px;object-fit:cover;">
              @endif
              <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="form-text">JPG, PNG, or WEBP up to 2 MB.</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Section 2: Organization & Skills -->
    <div class="card">
      <div class="section-card-head">
        <span class="section-icon-chip" style="background:var(--dyg-success-soft);color:var(--dyg-success);"><i class="bi bi-briefcase"></i></span>
        <div>
          <div class="fw-bold fs-14" style="line-height:1.2;">Organization &amp; Skills</div>
          <div class="fs-12 text-muted">Assign department, designation, manager, and joining date.</div>
        </div>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label required" for="joining_date">Joining Date</label>
            <input type="date" id="joining_date" name="joining_date" class="form-control" value="{{ old('joining_date', $emp->joining_date ?? now()->toDateString()) }}" required>
          </div>
          <div class="col-md-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0" for="department_id">Department</label>
              <button type="button" class="btn btn-link p-0 fs-11 fw-600 text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickDeptModal">+ Add New</button>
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
              <button type="button" class="btn btn-link p-0 fs-11 fw-600 text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickDesigModal">+ Add New</button>
            </div>
            <select id="designation_id" name="designation_id" class="form-select">
              <option value="">Select designation</option>
              @foreach($designations as $d)
                <option value="{{ $d->id }}" @selected(old('designation_id', $emp->designation_id ?? '') == $d->id)>{{ $d->title }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="manager_user_id">Reporting Manager</label>
            <select id="manager_user_id" name="manager_user_id" class="form-select">
              <option value="">None</option>
              @foreach($managers as $m)
                <option value="{{ $m->id }}" @selected(old('manager_user_id', $emp->manager_user_id ?? '') == $m->id)>
                  {{ $m->name }}{{ $m->role_name ? ' (' . $m->role_name . ')' : '' }}
                </option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label mb-0" for="employment_type">Employment Type</label>
              <button type="button" class="btn btn-link p-0 fs-11 fw-600 text-decoration-none" data-bs-toggle="modal" data-bs-target="#quickEmpTypeModal">+ Add New</button>
            </div>
            <select id="employment_type" name="employment_type" class="form-select">
              @foreach($employmentTypes as $t)
                <option value="{{ $t->name }}" @selected(old('employment_type', $emp->employment_type ?? 'Full-Time') === $t->name)>{{ $t->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="skills">Primary Skills</label>
            <input type="text" id="skills" name="skills" class="form-control" value="{{ old('skills', $emp->skills ?? '') }}" placeholder="Laravel, PHP, MySQL, React, Bootstrap 5">
            <div class="form-text fs-11">Comma-separated list of technologies and core skills.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT: Sticky Live ID Card, Login Access & Salary -->
  <div class="col-lg-4">
    <div class="sticky-side d-flex flex-column gap-4">
      <!-- Live Employee ID Preview Card -->
      <div class="card overflow-hidden">
        <div class="id-card-banner"></div>
        <div class="card-body pt-0 text-center pb-4">
          <div class="avatar avatar-xl mx-auto mb-2" id="empAvatarPreview" style="margin-top:-38px;background:{{ $emp->avatar_color ?? '#2563EB' }};border:4px solid var(--dyg-surface);box-shadow:0 8px 18px rgba(15,23,42,0.18);">
            {{ $emp ? strtoupper(substr($emp->first_name, 0, 1) . substr($emp->last_name, 0, 1)) : 'EM' }}
          </div>
          <h6 class="fw-bold mb-0" id="empNamePreview">{{ $emp ? $emp->first_name . ' ' . $emp->last_name : 'New Employee' }}</h6>
          <div class="fs-12 text-muted mb-2" id="empEmailPreview">{{ $emp->email ?? 'name@digyog.in' }}</div>
          <div class="d-flex justify-content-center flex-wrap gap-2">
            <span class="code-pill" id="empCodePreview">{{ $emp->employee_code ?? ($nextCode ?? 'DYG-001') }}</span>
            <span class="badge-soft badge-soft-success tabular-nums" id="empSalPreview">₹{{ $emp ? number_format($emp->monthly_salary) : '0' }}/mo</span>
          </div>
        </div>
      </div>

      <!-- Login & Compensation Card -->
      <div class="card">
        <div class="section-card-head">
          <span class="section-icon-chip" style="background:var(--dyg-warning-soft);color:#B45309;"><i class="bi bi-shield-lock"></i></span>
          <div>
            <div class="fw-bold fs-14" style="line-height:1.2;">Login &amp; Compensation</div>
            <div class="fs-11 text-muted">Role access &amp; monthly salary ref.</div>
          </div>
        </div>
        <div class="card-body p-4 d-flex flex-column gap-3">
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
            <label class="form-label" for="password">{{ $emp ? 'New Password (Optional)' : 'Login Password' }}</label>
            <div class="pw-field-wrap">
              <input type="password" id="password" name="password" class="form-control" placeholder="{{ $emp ? 'Leave blank to keep current' : 'Min 6 chars (blank = password)' }}" autocomplete="new-password">
              <button type="button" class="pw-eye-btn" data-toggle-pw="password" aria-label="Toggle password"><i class="bi bi-eye"></i></button>
            </div>
          </div>

          <div>
            <label class="form-label" for="password_confirmation">Confirm Password</label>
            <div class="pw-field-wrap">
              <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Re-enter password" autocomplete="new-password">
              <button type="button" class="pw-eye-btn" data-toggle-pw="password_confirmation" aria-label="Toggle confirm password"><i class="bi bi-eye"></i></button>
            </div>
          </div>

          <div>
            <label class="form-label required" for="monthly_salary">Monthly Salary Reference (₹)</label>
            <div class="input-group">
              <span class="input-group-text fw-bold">₹</span>
              <input type="number" step="0.01" min="0" id="monthly_salary" name="monthly_salary" class="form-control tabular-nums fw-600" value="{{ old('monthly_salary', $emp->monthly_salary ?? '') }}" placeholder="75000" required>
            </div>
            <div class="form-text fs-11">Used with payroll divisor for <strong>Attendance-Based Salary</strong>.</div>
          </div>

          <div class="d-flex flex-column gap-2 pt-2 border-top">
            <button type="submit" class="btn btn-primary w-100 py-2">
              <i class="bi bi-check2-circle me-1"></i>{{ $emp ? 'Update Employee' : 'Create Employee' }}
            </button>
            <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary w-100">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<!-- Quick Add Department Modal -->
<div class="modal fade" id="quickDeptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-building-add text-primary"></i>Add Department</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickDeptForm">
        <div class="modal-body row g-3">
          <div id="quickDeptError" class="col-12 d-none"><div class="alert alert-danger py-2 fs-12 mb-0"></div></div>
          <div class="col-md-4">
            <label class="form-label required">Code</label>
            <input type="text" name="code" class="form-control" value="DEP-{{ str_pad(count($departments) + 1, 2, '0', STR_PAD_LEFT) }}" placeholder="DEP-02" required>
          </div>
          <div class="col-md-8">
            <label class="form-label required">Department Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Backend Engineering" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">Save &amp; Select</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Quick Add Designation Modal -->
<div class="modal fade" id="quickDesigModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-award text-primary"></i>Add Designation</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickDesigForm">
        <div class="modal-body row g-3">
          <div id="quickDesigError" class="col-12 d-none"><div class="alert alert-danger py-2 fs-12 mb-0"></div></div>
          <div class="col-md-4">
            <label class="form-label required">Code</label>
            <input type="text" name="code" class="form-control" value="DSG-{{ str_pad(count($designations) + 1, 2, '0', STR_PAD_LEFT) }}" placeholder="DSG-02" required>
          </div>
          <div class="col-md-8">
            <label class="form-label required">Designation Title</label>
            <input type="text" name="title" class="form-control" placeholder="e.g. Senior Laravel Developer" required>
          </div>
          <div class="col-md-8">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select" id="quickDesigDept">
              <option value="">All / General</option>
              @foreach($departments as $d)
                <option value="{{ $d->id }}">{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Level</label>
            <input type="text" name="level" class="form-control" placeholder="L3 / M1">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">Save &amp; Select</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Quick Add Employment Type Modal -->
<div class="modal fade" id="quickEmpTypeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-briefcase text-primary"></i>Add Employment Type</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="quickEmpTypeForm">
        <div class="modal-body">
          <div id="quickEmpTypeError" class="d-none mb-2"><div class="alert alert-danger py-2 fs-12 mb-0"></div></div>
          <label class="form-label required">Type Name</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Freelancer, Consultant" required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">Save &amp; Select</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  (function () {
    const fn = document.getElementById('first_name');
    const ln = document.getElementById('last_name');
    const em = document.getElementById('email');
    const cd = document.getElementById('employee_code');
    const sal = document.getElementById('monthly_salary');
    const av = document.getElementById('empAvatarPreview');
    const nm = document.getElementById('empNamePreview');
    const ep = document.getElementById('empEmailPreview');
    const cp = document.getElementById('empCodePreview');
    const sp = document.getElementById('empSalPreview');

    function sync() {
      const f = (fn?.value || '').trim();
      const l = (ln?.value || '').trim();
      const full = (f + ' ' + l).trim();
      if (nm) nm.textContent = full || 'New Employee';
      if (av) av.textContent = ((f[0] || '') + (l[0] || '')).toUpperCase() || 'EM';
      if (ep) ep.textContent = (em?.value || '').trim() || 'name@digyog.in';
      if (cp) cp.textContent = (cd?.value || '').trim() || 'DYG-001';
      if (sp) {
        const v = Number(sal?.value || 0);
        sp.textContent = '₹' + v.toLocaleString('en-IN') + '/mo';
      }
    }
    [fn, ln, em, cd, sal].forEach(el => el?.addEventListener('input', sync));

    // Password eye toggles
    document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.togglePw);
        if (!target) return;
        const show = target.type === 'password';
        target.type = show ? 'text' : 'password';
        btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
      });
    });

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    document.getElementById('quickDeptForm')?.addEventListener('submit', async function (e) {
      e.preventDefault();
      const errWrap = document.getElementById('quickDeptError');
      errWrap.classList.add('d-none');
      const res = await fetch('{{ route("departments.store") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: new FormData(this)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        errWrap.querySelector('.alert').textContent = data.message || 'Could not save department.';
        errWrap.classList.remove('d-none');
        return;
      }
      document.getElementById('department_id')?.add(new Option(data.name, data.id, true, true));
      document.getElementById('quickDesigDept')?.add(new Option(data.name, data.id));
      bootstrap.Modal.getInstance(document.getElementById('quickDeptModal'))?.hide();
      this.reset();
      window.showToast?.(`Department "${data.name}" added & selected!`, 'success');
    });

    document.getElementById('quickDesigForm')?.addEventListener('submit', async function (e) {
      e.preventDefault();
      const errWrap = document.getElementById('quickDesigError');
      errWrap.classList.add('d-none');
      const res = await fetch('{{ route("designations.store") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: new FormData(this)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        errWrap.querySelector('.alert').textContent = data.message || 'Could not save designation.';
        errWrap.classList.remove('d-none');
        return;
      }
      document.getElementById('designation_id')?.add(new Option(data.title, data.id, true, true));
      bootstrap.Modal.getInstance(document.getElementById('quickDesigModal'))?.hide();
      this.reset();
      window.showToast?.(`Designation "${data.title}" added & selected!`, 'success');
    });

    document.getElementById('quickEmpTypeForm')?.addEventListener('submit', async function (e) {
      e.preventDefault();
      const errWrap = document.getElementById('quickEmpTypeError');
      errWrap.classList.add('d-none');
      const res = await fetch('{{ route("employment-types.store") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: new FormData(this)
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        errWrap.querySelector('.alert').textContent = data.message || 'Could not save employment type.';
        errWrap.classList.remove('d-none');
        return;
      }
      document.getElementById('employment_type')?.add(new Option(data.name, data.name, true, true));
      bootstrap.Modal.getInstance(document.getElementById('quickEmpTypeModal'))?.hide();
      this.reset();
      window.showToast?.(`Employment type "${data.name}" added & selected!`, 'success');
    });
  })();
</script>
@endpush
