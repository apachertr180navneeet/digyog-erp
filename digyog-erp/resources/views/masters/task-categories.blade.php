@extends('layouts.app')
@section('title', 'Task Categories Master')
@section('subtitle', 'Manage categories used when creating and filtering tasks.')

@section('actions')
  <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Tasks
  </a>
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addCatModal">
    <i class="bi bi-plus-lg me-1"></i>Add Category
  </button>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Total Categories</div><div class="kpi-value">{{ $categories->count() }}</div></div><div class="kpi-icon primary"><i class="bi bi-tags-fill"></i></div></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Active</div><div class="kpi-value">{{ $categories->where('is_active', true)->count() }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Linked Tasks</div><div class="kpi-value">{{ $categories->sum('tasks_count') }}</div></div><div class="kpi-icon info"><i class="bi bi-check2-square"></i></div></div></div></div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <div class="input-group input-group-sm" style="width:250px;">
        <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
        <input type="search" class="form-control" placeholder="Search category..." data-table-search="catTbl">
      </div>
      <span class="badge-soft badge-soft-primary"><span data-table-count="catTbl">{{ $categories->count() }}</span> Category(s)</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp" id="catTbl">
        <thead>
          <tr>
            <th style="width:52px;" class="text-center">#</th>
            <th>Code</th>
            <th>Category</th>
            <th>Time Duration</th>
            <th>Tasks</th>
            <th>Status</th>
            <th class="text-end" style="width:110px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($categories as $idx => $c)
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td><span class="code-pill">{{ $c->code }}</span></td>
              <td>
                <span class="d-inline-flex align-items-center gap-2">
                  <span style="width:12px;height:12px;border-radius:50%;background:{{ $c->color }};display:inline-block;"></span>
                  <strong class="fs-13">{{ $c->name }}</strong>
                </span>
              </td>
              <td>
                @php
                  $fmtDur = function ($total) {
                    if (!$total) return null;
                    $h = intdiv($total, 60);
                    $m = $total % 60;
                    return $h > 0 ? ($m > 0 ? "{$h}h {$m}m" : "{$h}h") : "{$m}m";
                  };
                  $normalLbl = $fmtDur($c->duration_minutes);
                  $delayLbl = $fmtDur($c->delay_minutes ?? null);
                @endphp
                @if($normalLbl || $delayLbl)
                  <div class="d-flex flex-wrap align-items-center gap-1">
                    @if($normalLbl)
                      <span class="badge-soft badge-soft-primary tabular-nums" title="Normal time (Blue)"><i class="bi bi-clock me-1"></i>0–{{ $normalLbl }}</span>
                    @endif
                    @if($delayLbl)
                      <span class="badge-soft badge-soft-danger tabular-nums" title="Delay Work after this time (Red)">&gt;{{ $delayLbl }}</span>
                    @endif
                  </div>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td><span class="tbl-count-chip"><i class="bi bi-check2-square text-primary"></i>{{ $c->tasks_count }} Tasks</span></td>
              <td>
                <form method="POST" action="{{ route('task-categories.toggle', $c->id) }}" class="mb-0">
                  @csrf
                  <button type="submit" class="tbl-status-btn {{ $c->is_active ? 'active' : 'inactive' }}" title="Click to toggle status">
                    <i class="bi bi-{{ $c->is_active ? 'check-circle-fill' : 'x-circle-fill' }}"></i>
                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                  </button>
                </form>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editCatModal{{ $c->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                  <form method="POST" action="{{ route('task-categories.destroy', $c->id) }}" data-confirm="Delete category {{ $c->name }}?">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Edit Modal -->
            <div class="modal fade" id="editCatModal{{ $c->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                  <form method="POST" action="{{ route('task-categories.update', $c->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Edit Category</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-md-4"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" value="{{ $c->code }}" required></div>
                      <div class="col-md-8"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control" value="{{ $c->name }}" required></div>
                      <div class="col-md-2"><label class="form-label">Color</label><input type="color" name="color" class="form-control form-control-color w-100" value="{{ $c->color }}"></div>
                      <div class="col-md-5">
                        <label class="form-label">Normal Time <span class="text-primary fs-11">(Blue)</span></label>
                        <div class="input-group">
                          <input type="number" name="duration_hours" class="form-control" min="0" max="999" value="{{ $c->duration_minutes ? intdiv($c->duration_minutes, 60) : '' }}" placeholder="0">
                          <span class="input-group-text">hr</span>
                          <input type="number" name="duration_mins" class="form-control" min="0" max="59" value="{{ $c->duration_minutes ? ($c->duration_minutes % 60) : '' }}" placeholder="0">
                          <span class="input-group-text">min</span>
                        </div>
                      </div>
                      <div class="col-md-5">
                        <label class="form-label">Delay Work After <span class="text-danger fs-11">(Red)</span></label>
                        <div class="input-group">
                          <input type="number" name="delay_hours" class="form-control" min="0" max="999" value="{{ !empty($c->delay_minutes) ? intdiv($c->delay_minutes, 60) : '' }}" placeholder="0">
                          <span class="input-group-text">hr</span>
                          <input type="number" name="delay_mins" class="form-control" min="0" max="59" value="{{ !empty($c->delay_minutes) ? ($c->delay_minutes % 60) : '' }}" placeholder="0">
                          <span class="input-group-text">min</span>
                        </div>
                      </div>
                      <div class="col-12">
                        <div class="fs-11 text-muted">
                          <span class="badge-soft badge-soft-primary me-1">0 – Normal</span> Blue &nbsp;•&nbsp;
                          <span class="badge-soft badge-soft-danger me-1" style="background:rgba(239,68,68,0.12);color:#DC2626;">Normal – Delay</span> Light Red (Delay) &nbsp;•&nbsp;
                          <span class="badge bg-danger me-1">&gt; Delay</span> Red (Delay Work)
                        </div>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update Category</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr><td colspan="7" class="text-center py-5 text-muted">No categories yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Modal -->
  <div class="modal fade" id="addCatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('task-categories.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-tags text-primary"></i>Add Task Category</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" value="{{ $nextCode }}" required></div>
            <div class="col-md-8"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control" placeholder="e.g. API Integration" required></div>
            <div class="col-md-2"><label class="form-label">Color</label><input type="color" name="color" class="form-control form-control-color w-100" value="#2563EB"></div>
            <div class="col-md-5">
              <label class="form-label">Normal Time <span class="text-primary fs-11">(Blue)</span></label>
              <div class="input-group">
                <input type="number" name="duration_hours" class="form-control" min="0" max="999" placeholder="2">
                <span class="input-group-text">hr</span>
                <input type="number" name="duration_mins" class="form-control" min="0" max="59" placeholder="0">
                <span class="input-group-text">min</span>
              </div>
            </div>
            <div class="col-md-5">
              <label class="form-label">Delay Work After <span class="text-danger fs-11">(Red)</span></label>
              <div class="input-group">
                <input type="number" name="delay_hours" class="form-control" min="0" max="999" placeholder="3">
                <span class="input-group-text">hr</span>
                <input type="number" name="delay_mins" class="form-control" min="0" max="59" placeholder="30">
                <span class="input-group-text">min</span>
              </div>
            </div>
            <div class="col-12">
              <div class="fs-11 text-muted">
                <span class="badge-soft badge-soft-primary me-1">0 – Normal</span> Blue &nbsp;•&nbsp;
                <span class="badge-soft badge-soft-danger me-1" style="background:rgba(239,68,68,0.12);color:#DC2626;">Normal – Delay</span> Light Red (Delay) &nbsp;•&nbsp;
                <span class="badge bg-danger me-1">&gt; Delay</span> Red (Delay Work)
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Category</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
