@extends('layouts.app')
@section('title', $team->name . ' (' . $team->code . ')')
@section('subtitle', ($team->dept_name ?? 'Cross-functional Squad') . ($team->lead_name ? ' • Lead: ' . $team->lead_name : ''))

@section('actions')
  <a href="{{ route('teams.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>All Teams</a>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Team Members</div><div class="kpi-value">{{ $members->count() }}</div></div><div class="kpi-icon primary"><i class="bi bi-people-fill"></i></div></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Assigned Projects</div><div class="kpi-value">{{ $projects->count() }}</div></div><div class="kpi-icon success"><i class="bi bi-kanban-fill"></i></div></div></div></div>
    <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Team Tasks</div><div class="kpi-value">{{ $tasks->count() }}</div></div><div class="kpi-icon warning"><i class="bi bi-check2-square"></i></div></div></div></div>
  </div>

  <div class="row g-4">
    <!-- TEAM MEMBERS (Employees) -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
          <span><i class="bi bi-people-fill text-primary me-2"></i>Team Members (Employees)</span>
          <span class="badge-soft badge-soft-primary">{{ $members->count() }}</span>
        </div>
        @if(auth()->user()->hasPermission('projects.manage') && $availableEmployees->count())
        <div class="card-body border-bottom py-3">
          <form method="POST" action="{{ route('teams.members.add', $team->id) }}" class="row g-2">@csrf
            <div class="col-md-6">
              <select name="employee_id" class="form-select form-select-sm" required>
                <option value="">Select employee...</option>
                @foreach($availableEmployees as $e)
                  <option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }} ({{ $e->employee_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <input type="text" name="role_in_team" class="form-control form-control-sm" placeholder="Role (Developer, QA)">
            </div>
            <div class="col-md-2">
              <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
            </div>
          </form>
        </div>
        @endif
        <div class="table-responsive">
          <table class="table table-erp">
            <thead><tr><th>Employee</th><th>Role in Team</th><th class="text-end">Action</th></tr></thead>
            <tbody>
              @forelse($members as $m)
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="avatar avatar-sm" style="background:{{ $m->avatar_color ?? '#2563EB' }};">{{ strtoupper(substr($m->first_name,0,1).substr($m->last_name,0,1)) }}</span>
                      <div>
                        <div class="fw-600 fs-13">{{ $m->first_name }} {{ $m->last_name }}</div>
                        <div class="fs-11 text-muted">{{ $m->employee_code }} {{ $m->designation_title ? '• '.$m->designation_title : '' }}</div>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge-soft badge-soft-secondary">{{ $m->role_in_team }}</span></td>
                  <td class="text-end">
                    @if(auth()->user()->hasPermission('projects.manage'))
                      <form method="POST" action="{{ route('teams.members.remove', [$team->id, $m->employee_id]) }}" onsubmit="return confirm('Remove member?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Remove"><i class="bi bi-x-lg"></i></button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center text-muted py-4">No employees assigned yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ASSIGNED PROJECTS -->
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header fw-bold d-flex justify-content-between align-items-center">
          <span><i class="bi bi-kanban-fill text-success me-2"></i>Assigned Projects (Working On)</span>
          <span class="badge-soft badge-soft-success">{{ $projects->count() }}</span>
        </div>
        @if(auth()->user()->hasPermission('projects.manage') && $availableProjects->count())
        <div class="card-body border-bottom py-3">
          <form method="POST" action="{{ route('teams.projects.assign', $team->id) }}" class="row g-2">@csrf
            <div class="col-md-9">
              <select name="project_id" class="form-select form-select-sm" required>
                <option value="">Select project to assign...</option>
                @foreach($availableProjects as $p)
                  <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <button type="submit" class="btn btn-sm btn-primary w-100">Assign</button>
            </div>
          </form>
        </div>
        @endif
        <div class="table-responsive">
          <table class="table table-erp">
            <thead><tr><th>Project</th><th>Progress</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
              @forelse($projects as $p)
                <tr>
                  <td>
                    <div class="fw-600 fs-13">{{ $p->name }}</div>
                    <div class="fs-11 text-muted">{{ $p->code }} • {{ $p->client_name }}</div>
                  </td>
                  <td><span class="fw-600 fs-12 tabular-nums">{{ $p->progress_percent }}%</span></td>
                  <td><span class="badge-soft badge-soft-{{ $p->status === 'Completed' ? 'success' : 'primary' }}">{{ $p->status }}</span></td>
                  <td class="text-end">
                    @if(auth()->user()->hasPermission('projects.manage'))
                      <form method="POST" action="{{ route('teams.projects.remove', [$team->id, $p->id]) }}" onsubmit="return confirm('Unassign project?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Unassign"><i class="bi bi-x-lg"></i></button>
                      </form>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No projects assigned to this team yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
