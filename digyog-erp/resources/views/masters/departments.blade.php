@extends('layouts.app')
@section('title', 'Departments Master')
@section('subtitle', 'Create and manage company departments used across employees, teams, and reports.')

@section('actions')
  <a href="{{ route('designations.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-award me-1"></i>Designations Master
  </a>
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDeptModal">
    <i class="bi bi-plus-lg me-1"></i>Add Department
  </button>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Departments</div><div class="kpi-value">{{ $departments->count() }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-building"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Active</div><div class="kpi-value">{{ $departments->where('is_active', true)->count() }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Linked Employees</div><div class="kpi-value">{{ $departments->sum('employee_count') }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:260px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search department..." data-table-search="deptTable">
        </div>
        <select class="form-select form-select-sm" style="width:auto;" data-table-filter="deptTable">
          <option value="all">All Status</option>
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge-soft badge-soft-primary"><span data-table-count="deptTable">{{ $departments->count() }}</span> Department(s)</span>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-erp" id="deptTable">
        <thead>
          <tr>
            <th style="width:52px;" class="text-center">#</th>
            <th>Code</th>
            <th>Department</th>
            <th>Department Head</th>
            <th>Designations</th>
            <th>Employees</th>
            <th>Status</th>
            <th class="text-end" style="width:110px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($departments as $idx => $d)
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td><span class="code-pill">{{ $d->code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="tbl-entity-icon"><i class="bi bi-building"></i></span>
                  <div>
                    <div class="fw-600" style="line-height:1.25;">{{ $d->name }}</div>
                    <div class="fs-11 text-muted">Created {{ \Carbon\Carbon::parse($d->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y') }}</div>
                  </div>
                </div>
              </td>
              <td>
                @if($d->head_name)
                  <span class="d-inline-flex align-items-center gap-2">
                    <span class="avatar avatar-sm" style="background:#2563EB;width:28px;height:28px;font-size:10.5px;">{{ strtoupper(substr($d->head_name, 0, 2)) }}</span>
                    <span class="fw-500">{{ $d->head_name }}</span>
                  </span>
                @else
                  <span class="text-muted fs-12">Not assigned</span>
                @endif
              </td>
              <td><span class="tbl-count-chip"><i class="bi bi-award text-primary"></i>{{ $d->designation_count }} Roles</span></td>
              <td><span class="tbl-count-chip"><i class="bi bi-people text-success"></i>{{ $d->employee_count }} Staff</span></td>
              <td>
                <form method="POST" action="{{ route('departments.toggle', $d->id) }}" class="mb-0">
                  @csrf
                  <button type="submit" class="tbl-status-btn {{ $d->is_active ? 'active' : 'inactive' }}" title="Click to toggle status">
                    <i class="bi bi-{{ $d->is_active ? 'check-circle-fill' : 'x-circle-fill' }}"></i>
                    {{ $d->is_active ? 'Active' : 'Inactive' }}
                  </button>
                </form>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editDeptModal{{ $d->id }}" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('departments.destroy', $d->id) }}" onsubmit="return confirm('Delete department {{ $d->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Edit Modal -->
            <div class="modal fade" id="editDeptModal{{ $d->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form method="POST" action="{{ route('departments.update', $d->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Department</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-md-4">
                        <label class="form-label required">Code</label>
                        <input type="text" name="code" class="form-control" value="{{ $d->code }}" required>
                      </div>
                      <div class="col-md-8">
                        <label class="form-label required">Department Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $d->name }}" required>
                      </div>
                      <div class="col-12">
                        <label class="form-label">Department Head</label>
                        <select name="head_user_id" class="form-select">
                          <option value="">None</option>
                          @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($d->head_user_id == $u->id)>{{ $u->name }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update Department</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5">
                <i class="bi bi-building fs-2 text-muted d-block mb-2"></i>
                <div class="fw-600 mb-1">No departments added yet</div>
                <div class="fs-12 text-muted mb-3">Add your first department (e.g. Engineering, HR, QA, UI/UX) so it appears in Employee forms.</div>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDeptModal">
                  <i class="bi bi-plus-lg me-1"></i>Add First Department
                </button>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 fs-12 text-muted">
      <span>Showing <strong class="text-body">{{ $departments->count() }}</strong> department record(s)</span>
      <span>Click status button to toggle Active / Inactive</span>
    </div>
  </div>

  <!-- Add Modal -->
  <div class="modal fade" id="addDeptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('departments.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-building-add text-primary me-2"></i>Add Department</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4">
              <label class="form-label required">Code</label>
              <input type="text" name="code" class="form-control" value="{{ $nextCode }}" placeholder="DEP-01" required>
            </div>
            <div class="col-md-8">
              <label class="form-label required">Department Name</label>
              <input type="text" name="name" class="form-control" placeholder="e.g. Backend Engineering" required>
            </div>
            <div class="col-12">
              <label class="form-label">Department Head</label>
              <select name="head_user_id" class="form-select">
                <option value="">None</option>
                @foreach($users as $u)
                  <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Department</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
