@extends('layouts.app')
@section('title', 'Designations Master')
@section('subtitle', 'Manage employee job titles, department mapping, and hierarchy levels.')

@section('actions')
  <a href="{{ route('departments.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-building me-1"></i>Departments Master
  </a>
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDesigModal">
    <i class="bi bi-plus-lg me-1"></i>Add Designation
  </button>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Designations</div><div class="kpi-value">{{ $designations->count() }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-award-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Active</div><div class="kpi-value">{{ $designations->where('is_active', true)->count() }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Linked Employees</div><div class="kpi-value">{{ $designations->sum('employee_count') }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <h6 class="mb-0 fw-bold">Designation Directory</h6>
      <span class="fs-12 text-muted">{{ $designations->count() }} designation(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp">
        <thead>
          <tr>
            <th>Code</th>
            <th>Designation Title</th>
            <th>Department</th>
            <th>Level</th>
            <th>Employees</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($designations as $d)
            <tr>
              <td><span class="fw-600 text-primary">{{ $d->code }}</span></td>
              <td class="fw-600">{{ $d->title }}</td>
              <td>{{ $d->department_name ?? 'All / General' }}</td>
              <td>@if($d->level)<span class="badge-soft badge-soft-secondary">{{ $d->level }}</span>@else — @endif</td>
              <td><span class="badge-soft badge-soft-info">{{ $d->employee_count }}</span></td>
              <td>
                <span class="badge-soft badge-soft-{{ $d->is_active ? 'success' : 'danger' }}">
                  {{ $d->is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDesigModal{{ $d->id }}" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('designations.destroy', $d->id) }}" onsubmit="return confirm('Delete designation {{ $d->title }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Edit Modal -->
            <div class="modal fade" id="editDesigModal{{ $d->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form method="POST" action="{{ route('designations.update', $d->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Designation</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-md-4">
                        <label class="form-label required">Code</label>
                        <input type="text" name="code" class="form-control" value="{{ $d->code }}" required>
                      </div>
                      <div class="col-md-8">
                        <label class="form-label required">Title</label>
                        <input type="text" name="title" class="form-control" value="{{ $d->title }}" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                          <option value="">All / General</option>
                          @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected($d->department_id == $dept->id)>{{ $dept->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-md-3">
                        <label class="form-label">Level</label>
                        <input type="text" name="level" class="form-control" value="{{ $d->level }}" placeholder="L3 / M1">
                      </div>
                      <div class="col-md-3 d-flex align-items-end pb-2">
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="dsgActive{{ $d->id }}" @checked($d->is_active)>
                          <label class="form-check-label fw-600" for="dsgActive{{ $d->id }}">Active</label>
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update Designation</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr>
              <td colspan="7" class="text-center py-5">
                <i class="bi bi-award fs-2 text-muted d-block mb-2"></i>
                <div class="fw-600 mb-1">No designations added yet</div>
                <div class="fs-12 text-muted mb-3">Add job titles (e.g. Senior Laravel Developer, Team Lead, HR Manager) so they appear in Employee forms.</div>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addDesigModal">
                  <i class="bi bi-plus-lg me-1"></i>Add First Designation
                </button>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Modal -->
  <div class="modal fade" id="addDesigModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('designations.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-award text-primary me-2"></i>Add Designation</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4">
              <label class="form-label required">Code</label>
              <input type="text" name="code" class="form-control" value="{{ $nextCode }}" placeholder="DSG-01" required>
            </div>
            <div class="col-md-8">
              <label class="form-label required">Title</label>
              <input type="text" name="title" class="form-control" placeholder="e.g. Senior Laravel Developer" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Department</label>
              <select name="department_id" class="form-select">
                <option value="">All / General</option>
                @foreach($departments as $dept)
                  <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Level</label>
              <input type="text" name="level" class="form-control" placeholder="L3 / M1">
            </div>
            <div class="col-md-3 d-flex align-items-end pb-2">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newDsgActive" checked>
                <label class="form-check-label fw-600" for="newDsgActive">Active</label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Designation</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
