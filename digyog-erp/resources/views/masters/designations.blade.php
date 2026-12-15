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
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:260px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search designation..." data-table-search="desigTable">
        </div>
        <select class="form-select form-select-sm" style="width:auto;" data-table-filter="desigTable">
          <option value="all">All Status</option>
          <option value="Active">Active</option>
          <option value="Inactive">Inactive</option>
        </select>
      </div>
      <span class="badge-soft badge-soft-primary"><span data-table-count="desigTable">{{ $designations->count() }}</span> Designation(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp" id="desigTable">
        <thead>
          <tr>
            <th style="width:52px;" class="text-center">#</th>
            <th>Code</th>
            <th>Designation</th>
            <th>Department</th>
            <th>Level</th>
            <th>Employees</th>
            <th>Status</th>
            <th class="text-end" style="width:110px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($designations as $idx => $d)
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td><span class="code-pill">{{ $d->code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="tbl-entity-icon"><i class="bi bi-award"></i></span>
                  <div>
                    <div class="fw-600" style="line-height:1.25;">{{ $d->title }}</div>
                    <div class="fs-11 text-muted">Created {{ \Carbon\Carbon::parse($d->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y') }}</div>
                  </div>
                </div>
              </td>
              <td>{{ $d->department_name ?? 'All / General' }}</td>
              <td>@if($d->level)<span class="badge-soft badge-soft-secondary">{{ $d->level }}</span>@else <span class="text-muted">—</span> @endif</td>
              <td><span class="tbl-count-chip"><i class="bi bi-people text-success"></i>{{ $d->employee_count }} Staff</span></td>
              <td>
                <form method="POST" action="{{ route('designations.toggle', $d->id) }}" class="mb-0">
                  @csrf
                  <button type="submit" class="tbl-status-btn {{ $d->is_active ? 'active' : 'inactive' }}" title="Click to toggle status">
                    <i class="bi bi-{{ $d->is_active ? 'check-circle-fill' : 'x-circle-fill' }}"></i>
                    {{ $d->is_active ? 'Active' : 'Inactive' }}
                  </button>
                </form>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editDesigModal{{ $d->id }}" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="POST" action="{{ route('designations.destroy', $d->id) }}" onsubmit="return confirm('Delete designation {{ $d->title }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button>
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
                      <div class="col-md-8">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                          <option value="">All / General</option>
                          @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected($d->department_id == $dept->id)>{{ $dept->name }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label">Level</label>
                        <input type="text" name="level" class="form-control" value="{{ $d->level }}" placeholder="L3 / M1">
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
              <td colspan="8" class="text-center py-5">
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
    <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 fs-12 text-muted">
      <span>Showing <strong class="text-body">{{ $designations->count() }}</strong> designation record(s)</span>
      <span>Click status button to toggle Active / Inactive</span>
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
            <div class="col-md-8">
              <label class="form-label">Department</label>
              <select name="department_id" class="form-select">
                <option value="">All / General</option>
                @foreach($departments as $dept)
                  <option value="{{ $dept->id }}">{{ $dept->name }}</option>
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
            <button type="submit" class="btn btn-sm btn-primary">Save Designation</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
