@extends('layouts.app')
@section('title', 'Employees')
@section('subtitle', 'Manage employee directory, roles, departments, and compensation.')

@section('actions')
  <div class="d-flex flex-wrap gap-2">
    @if(auth()->user()->hasPermission('tasks.view'))
      <a href="{{ route('tasks.daily') }}" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-calendar2-check me-1"></i>Daily Work
      </a>
    @endif
    <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary">
      <i class="bi bi-person-plus-fill me-1"></i>Add Employee
    </a>
  </div>
@endsection

@section('content')
  <!-- KPI Summary Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Total Employees</div>
            <div class="kpi-value">{{ $stats['total'] }}</div>
          </div>
          <div class="kpi-icon primary"><i class="bi bi-people-fill"></i></div>
        </div>
        <div class="kpi-meta">Registered workforce</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Active</div>
            <div class="kpi-value">{{ $stats['active'] }}</div>
          </div>
          <div class="kpi-icon success"><i class="bi bi-person-check-fill"></i></div>
        </div>
        <div class="kpi-meta">Currently working</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">On Leave</div>
            <div class="kpi-value">{{ $stats['on_leave'] }}</div>
          </div>
          <div class="kpi-icon warning"><i class="bi bi-calendar2-minus-fill"></i></div>
        </div>
        <div class="kpi-meta">Approved absence</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Departments</div>
            <div class="kpi-value">{{ $stats['departments'] }}</div>
          </div>
          <div class="kpi-icon info"><i class="bi bi-building"></i></div>
        </div>
        <div class="kpi-meta">Configured teams</div>
      </div>
    </div>
  </div>

  <!-- Employee Directory Card -->
  <div class="card">
    <div class="table-toolbar">
      <form method="GET" action="{{ route('employees.index') }}" class="d-flex flex-wrap align-items-center gap-2 w-100">
        <div class="input-group input-group-sm" style="max-width:290px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, code, email, phone...">
        </div>
        <select name="department_id" class="form-select form-select-sm" style="width:auto;min-width:165px;">
          <option value="">All Departments</option>
          @foreach($departments as $d)
            <option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>
          @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width:auto;min-width:135px;">
          <option value="">All Status</option>
          @foreach(['Active', 'On Leave', 'Probation', 'Inactive'] as $st)
            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request()->hasAny(['q', 'department_id', 'status']) && (request('q') || request('department_id') || request('status')))
          <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
        <span class="ms-lg-auto fs-12 text-muted fw-600">{{ $employees->count() }} record(s)</span>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-erp">
        <thead>
          <tr>
            <th>Code</th>
            <th>Employee</th>
            <th>Department &amp; Role</th>
            <th>Manager</th>
            <th>Joining Date</th>
            <th>Monthly Ref (₹)</th>
            <th>Today's Work</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($employees as $e)
            @php
              $initials = strtoupper(substr($e->first_name, 0, 1) . substr($e->last_name, 0, 1));
              $tone = match($e->status) {
                'Active' => 'success',
                'On Leave' => 'warning',
                'Inactive' => 'danger',
                default => 'info',
              };
            @endphp
            <tr>
              <td><span class="fw-600 text-primary">{{ $e->employee_code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  @if(!empty($e->image_path))
                    <img src="{{ asset($e->image_path) }}" alt="{{ $e->first_name }}" class="rounded-circle flex-shrink-0" style="width:32px;height:32px;object-fit:cover;">
                  @else
                    <span class="avatar avatar-sm" style="background:{{ $e->avatar_color ?? '#2563EB' }};">{{ $initials }}</span>
                  @endif
                  <div>
                    <a href="{{ route('employees.show', $e->id) }}" class="fw-600 text-body d-block" style="line-height:1.25;">{{ $e->first_name }} {{ $e->last_name }}</a>
                    <div class="fs-11 text-muted">{{ $e->email }} {{ $e->phone ? '• ' . $e->phone : '' }}</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $e->department_name ?? '—' }}</div>
                <div class="fs-11 text-muted">{{ $e->designation_title ?? $e->employment_type }}</div>
              </td>
              <td class="fs-13">{{ $e->manager_name ?: '—' }}</td>
              <td class="fs-13 tabular-nums">{{ \Carbon\Carbon::parse($e->joining_date)->format('d-m-Y') }}</td>
              <td class="fw-600 tabular-nums">₹{{ number_format($e->monthly_salary) }}</td>
              @php
                $tw = ($todayWorkByEmp ?? collect())->get($e->id);
                $twDone = (int) ($tw->completed ?? 0);
                $twAssigned = (int) ($tw->assigned ?? 0);
                $twMins = (int) ($tw->minutes ?? 0);
                $twTime = $twMins > 0
                  ? ((intdiv($twMins, 60) > 0 ? intdiv($twMins, 60) . 'h ' : '') . ($twMins % 60 > 0 ? ($twMins % 60) . 'm' : ''))
                  : '';
              @endphp
              <td class="fs-12 tabular-nums">
                @if(auth()->user()->hasPermission('tasks.view'))
                  <a href="{{ route('tasks.daily', ['employee_id' => $e->id, 'date' => $todayDate ?? now('Asia/Kolkata')->toDateString()]) }}" class="text-decoration-none d-inline-flex flex-column gap-1" title="View Daily Work">
                    <span class="badge-soft {{ $twDone > 0 ? 'badge-soft-success fw-600' : 'badge-soft-secondary' }}">{{ $twDone }} Done</span>
                    <span class="fs-11 text-muted">{{ $twAssigned }} Assigned @if($twTime !== '') • {{ trim($twTime) }} @endif</span>
                  </a>
                @else
                  <span class="badge-soft {{ $twDone > 0 ? 'badge-soft-success fw-600' : 'badge-soft-secondary' }}">{{ $twDone }} Done</span>
                  <div class="fs-11 text-muted">{{ $twAssigned }} Assigned @if($twTime !== '') • {{ trim($twTime) }} @endif</div>
                @endif
              </td>
              <td>
                <form method="POST" action="{{ route('employees.toggle', $e->id) }}" class="mb-0">
                  @csrf
                  <button type="submit" class="tbl-status-btn {{ $e->status === 'Active' ? 'active' : 'inactive' }}" title="Click to toggle Active / Inactive">
                    <i class="bi bi-{{ $e->status === 'Active' ? 'check-circle-fill' : 'x-circle-fill' }}"></i>
                    {{ $e->status }}
                  </button>
                </form>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="{{ route('employees.show', $e->id) }}" class="tbl-action-btn view" title="View Profile"><i class="bi bi-eye"></i></a>
                  <a href="{{ route('employees.edit', $e->id) }}" class="tbl-action-btn edit" title="Edit Employee &amp; Login"><i class="bi bi-pencil"></i></a>
                  <form method="POST" action="{{ route('employees.destroy', $e->id) }}" data-confirm="Delete {{ $e->first_name }} {{ $e->last_name }}?">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete Employee"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center py-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                  <i class="bi bi-people fs-3"></i>
                </div>
                <h6 class="fw-bold mb-1">No employees found</h6>
                <p class="text-muted fs-13 mb-3">Onboard your first employee to start tracking attendance, projects, leaves, and payroll.</p>
                <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus-fill me-1"></i>Add First Employee</a>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
