@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('subtitle', 'Manage system roles and control module-level access permissions across the ERP.')

@section('actions')
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addRoleModal">
    <i class="bi bi-plus-lg me-1"></i>Add Role
  </button>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Roles</div><div class="kpi-value">{{ $roles->count() }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-shield-lock-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Permissions</div><div class="kpi-value">{{ $totalPermissions }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-key-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Assigned Users</div><div class="kpi-value">{{ $roles->sum('users_count') }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <h6 class="mb-0 fw-bold"><i class="bi bi-shield-check text-primary me-2"></i>System Roles Directory</h6>
      <span class="badge-soft badge-soft-primary">{{ $roles->count() }} Role(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp">
        <thead>
          <tr>
            <th style="width:52px;" class="text-center">#</th>
            <th>Role</th>
            <th>Slug</th>
            <th>Description</th>
            <th>Users</th>
            <th>Permissions</th>
            <th class="text-end" style="width:180px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach($roles as $idx => $r)
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="tbl-entity-icon"><i class="bi bi-shield-{{ $r->slug === 'admin' ? 'fill-check' : 'lock' }}"></i></span>
                  <span class="fw-600">{{ $r->name }}</span>
                </div>
              </td>
              <td><span class="code-pill">{{ $r->slug }}</span></td>
              <td class="fs-13 text-muted">{{ $r->description ?? '—' }}</td>
              <td><span class="tbl-count-chip"><i class="bi bi-people text-success"></i>{{ $r->users_count }} Users</span></td>
              <td>
                <span class="tbl-count-chip">
                  <i class="bi bi-key text-primary"></i>{{ $r->slug === 'admin' ? $totalPermissions : $r->permissions_count }} / {{ $totalPermissions }}
                </span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1 align-items-center">
                  <a href="{{ route('roles.permissions', $r->id) }}" class="tbl-action-btn view" title="Manage Permissions">
                    <i class="bi bi-sliders"></i>
                  </a>
                  <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editRoleModal{{ $r->id }}" title="Edit Role">
                    <i class="bi bi-pencil"></i>
                  </button>
                  @if($r->slug !== 'admin')
                  <form method="POST" action="{{ route('roles.destroy', $r->id) }}" onsubmit="return confirm('Delete role {{ $r->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete Role"><i class="bi bi-trash"></i></button>
                  </form>
                  @endif
                </div>
              </td>
            </tr>

            <!-- Edit Role Modal -->
            <div class="modal fade" id="editRoleModal{{ $r->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form method="POST" action="{{ route('roles.update', $r->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Edit Role</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-12">
                        <label class="form-label required">Role Name</label>
                        <input type="text" name="name" class="form-control" value="{{ $r->name }}" required>
                      </div>
                      <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ $r->description }}</textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update Role</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Role Modal -->
  <div class="modal fade" id="addRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('roles.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-shield-plus text-primary"></i>Add New Role</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-12">
              <label class="form-label required">Role Name</label>
              <input type="text" name="name" class="form-control" placeholder="e.g. QA Lead, Accounts Manager" required>
            </div>
            <div class="col-12">
              <label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="2" placeholder="Briefly describe access scope..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Create &amp; Assign Permissions</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
