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
      <h6 class="mb-0 fw-bold">Department Directory</h6>
      <span class="fs-12 text-muted">{{ $departments->count() }} department(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp">
        <thead>
          <tr>
            <th>Code</th>
            <th>Department Name</th>
            <th>Department Head</th>
            <th>Designations</th>
            <th>Employees</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($departments as $d)
            <tr>
              <td><span class="fw-600 text-primary">{{ $d->code }}</span></td>
              <td class="fw-600">{{ $d->name }}</td>
              <td>{{ $d->head_name ?? '—' }}</td>
              <td><span class="badge-soft badge-soft-secondary">{{ $d->designation_count }}</span></td>
              <td><span class="badge-soft badge-soft-info">{{ $d->employee_count }}</span></td>
              <td>
                <span class="badge-soft badge-soft-{{ $d->is_active ? 'success' : 'danger' }}">
                  {{ $d->is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDeptModal{{ $d->id }}" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('departments.destroy', $d->id) }}" onsubmit="return confirm('Delete department {{ $d->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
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
                      <div class="col-md-8">
                        <label class="form-label">Department Head</label>
                        <select name="head_user_id" class="form-select">
                          <option value="">None</option>
                          @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($d->head_user_id == $u->id)>{{ $u->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-md-4 d-flex align-items-end pb-2">
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="deptActive{{ $d->id }}" @checked($d->is_active)>
                          <label class="form-check-label fw-600" for="deptActive{{ $d->id }}">Active</label>
                        </div>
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
              <td colspan="7" class="text-center py-5">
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
            <div class="col-md-8">
              <label class="form-label">Department Head</label>
              <select name="head_user_id" class="form-select">
                <option value="">None</option>
                @foreach($users as $u)
                  <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4 d-flex align-items-end pb-2">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newDeptActive" checked>
                <label class="form-check-label fw-600" for="newDeptActive">Active</label>
              </div>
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
