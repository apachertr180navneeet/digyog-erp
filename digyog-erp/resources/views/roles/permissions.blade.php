@extends('layouts.app')
@section('title', 'Permissions — ' . $role->name)
@section('subtitle', 'Select which modules and actions users with the ' . $role->name . ' role can access.')

@section('actions')
  <a href="{{ route('roles.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Roles
  </a>
@endsection

@section('content')
  @if($role->slug === 'admin')
    <div class="policy-banner mb-4">
      <i class="bi bi-shield-fill-check text-primary fs-5"></i>
      <div><strong>Admin Role:</strong> Always has full access to all modules and actions across Digyog ERP.</div>
    </div>
  @endif

  <form method="POST" action="{{ route('roles.permissions.save', $role->id) }}">
    @csrf
    <div class="card mb-4">
      <div class="table-toolbar border-bottom">
        <div class="d-flex align-items-center gap-2">
          <span class="code-pill">{{ $role->slug }}</span>
          <strong class="fs-14">Permission Matrix</strong>
        </div>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllPerms">Select All</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" id="btnClearAllPerms">Clear All</button>
          <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Permissions</button>
        </div>
      </div>

      <div class="card-body">
        <div class="row g-3">
          @foreach($grouped as $module => $perms)
            <div class="col-xl-4 col-md-6">
              <div class="border rounded-3 p-3 h-100" style="background:var(--dyg-surface-alt);border-color:var(--dyg-border) !important;">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                  <strong class="fs-13"><i class="bi bi-folder2-open text-primary me-1"></i>{{ $module }}</strong>
                  <span class="badge-soft badge-soft-secondary">{{ $perms->count() }}</span>
                </div>
                <div class="d-flex flex-column gap-2">
                  @foreach($perms as $p)
                    <label class="d-flex align-items-center gap-2 fs-13" style="cursor:pointer;">
                      <input type="checkbox" name="permissions[]" value="{{ $p->id }}" class="form-check-input perm-check m-0" @checked($role->slug === 'admin' || in_array($p->id, $assignedIds))>
                      <span>{{ $p->name }}</span>
                    </label>
                  @endforeach
                </div>
              </div>
            </div>
          @endforeach
        </div>
      </div>

      <div class="card-footer d-flex justify-content-end gap-2">
        <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Save Permissions</button>
      </div>
    </div>
  </form>
@endsection

@push('scripts')
<script>
  document.getElementById('btnSelectAllPerms')?.addEventListener('click', () => {
    document.querySelectorAll('.perm-check').forEach(cb => cb.checked = true);
  });
  document.getElementById('btnClearAllPerms')?.addEventListener('click', () => {
    document.querySelectorAll('.perm-check').forEach(cb => cb.checked = false);
  });
</script>
@endpush
