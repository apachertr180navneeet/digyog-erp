@extends('layouts.app')
@section('title', 'Teams')
@section('subtitle', 'Create squads, assign employees, and map which team is working on which project.')

@section('actions')
  @if(auth()->user()->hasPermission('projects.manage'))
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal">
      <i class="bi bi-plus-lg me-1"></i>Create Team
    </button>
  @endif
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total Teams</div><div class="kpi-value">{{ $teams->count() }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-diagram-3-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Assigned Seats</div><div class="kpi-value">{{ $teams->sum('members_count') }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Active Project Links</div><div class="kpi-value">{{ $teams->sum('projects_count') }}</div></div>
          <div class="kpi-icon info"><i class="bi bi-kanban-fill"></i></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:250px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search team, lead, project..." data-table-search="teamsTbl">
        </div>
      </div>
      <span class="badge-soft badge-soft-primary"><span data-table-count="teamsTbl">{{ $teams->count() }}</span> Team(s)</span>
    </div>

    <div class="table-responsive">
      <table class="table table-erp" id="teamsTbl">
        <thead>
          <tr>
            <th style="width:48px;" class="text-center">#</th>
            <th>Code</th>
            <th>Team &amp; Department</th>
            <th>Team Leader</th>
            <th>Members</th>
            <th>Working On (Projects)</th>
            <th>Status</th>
            <th class="text-end" style="width:150px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($teams as $idx => $t)
            @php
              $mList = $teamMembers->get($t->id, collect());
              $pList = $teamProjects->get($t->id, collect());
            @endphp
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td><span class="code-pill">{{ $t->code }}</span></td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="tbl-entity-icon"><i class="bi bi-diagram-3"></i></span>
                  <div>
                    <a href="{{ route('teams.show', $t->id) }}" class="fw-600 text-body d-block" style="line-height:1.25;">{{ $t->name }}</a>
                    <div class="fs-11 text-muted">{{ $t->dept_name ?? 'Cross-functional' }}</div>
                  </div>
                </div>
              </td>
              <td>{{ $t->lead_name ?: '—' }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar-group">
                    @foreach($mList->take(3) as $mm)
                      <span class="avatar avatar-sm" style="background:{{ $mm->avatar_color ?? '#2563EB' }};width:26px;height:26px;font-size:10px;" title="{{ $mm->first_name }} {{ $mm->last_name }}">
                        {{ strtoupper(substr($mm->first_name,0,1).substr($mm->last_name,0,1)) }}
                      </span>
                    @endforeach
                  </div>
                  <span class="tbl-count-chip">{{ $t->members_count }}</span>
                </div>
              </td>
              <td>
                @forelse($pList as $pp)
                  <span class="badge-soft badge-soft-info me-1 mb-1" title="{{ $pp->name }}">{{ $pp->code }}</span>
                @empty
                  <span class="text-muted fs-12">No project assigned</span>
                @endforelse
              </td>
              <td>
                @if(auth()->user()->hasPermission('projects.manage'))
                  <form method="POST" action="{{ route('teams.toggle', $t->id) }}" class="mb-0">
                    @csrf
                    <button type="submit" class="tbl-status-btn {{ $t->is_active ? 'active' : 'inactive' }}" title="Click to toggle status">
                      <i class="bi bi-{{ $t->is_active ? 'check-circle-fill' : 'x-circle-fill' }}"></i>
                      {{ $t->is_active ? 'Active' : 'Inactive' }}
                    </button>
                  </form>
                @else
                  <span class="badge-soft badge-soft-{{ $t->is_active ? 'success' : 'danger' }}">{{ $t->is_active ? 'Active' : 'Inactive' }}</span>
                @endif
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="{{ route('teams.show', $t->id) }}" class="tbl-action-btn view" title="Manage Members &amp; Projects"><i class="bi bi-people"></i></a>
                  @if(auth()->user()->hasPermission('projects.manage'))
                    <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editTeamModal{{ $t->id }}" title="Edit Team"><i class="bi bi-pencil"></i></button>
                    <form method="POST" action="{{ route('teams.destroy', $t->id) }}" onsubmit="return confirm('Delete team {{ $t->name }}?')">
                      @csrf @method('DELETE')
                      <button type="submit" class="tbl-action-btn delete" title="Delete Team"><i class="bi bi-trash"></i></button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>

            <!-- Edit Team Modal -->
            <div class="modal fade" id="editTeamModal{{ $t->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form method="POST" action="{{ route('teams.update', $t->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Edit Team</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-md-4"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" value="{{ $t->code }}" required></div>
                      <div class="col-md-8"><label class="form-label required">Team Name</label><input type="text" name="name" class="form-control" value="{{ $t->name }}" required></div>
                      <div class="col-md-6"><label class="form-label">Department</label><select name="department_id" class="form-select"><option value="">Cross-functional</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected($t->department_id == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
                      <div class="col-md-6"><label class="form-label">Team Leader</label><select name="leader_id" class="form-select"><option value="">Select leader</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected($t->leader_id == $e->id)>{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select></div>
                      <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2">{{ $t->description }}</textarea></div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update Team</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5">
                <i class="bi bi-diagram-3 fs-2 text-muted d-block mb-2"></i>
                <div class="fw-600 mb-1">No teams created yet</div>
                <div class="fs-12 text-muted mb-3">Create a team to assign employees and track which squad is working on each project.</div>
                @if(auth()->user()->hasPermission('projects.manage'))
                  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTeamModal"><i class="bi bi-plus-lg me-1"></i>Create First Team</button>
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add Team Modal -->
  <div class="modal fade" id="addTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('teams.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-diagram-3 text-primary"></i>Create Team</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4"><label class="form-label required">Code</label><input type="text" name="code" class="form-control" value="{{ $nextCode }}" placeholder="TM-01" required></div>
            <div class="col-md-8"><label class="form-label required">Team Name</label><input type="text" name="name" class="form-control" placeholder="e.g. Core Backend Squad" required></div>
            <div class="col-md-6"><label class="form-label">Department</label><select name="department_id" class="form-select"><option value="">Cross-functional</option>@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Team Leader</label><select name="leader_id" class="form-select"><option value="">Select leader</option>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2" placeholder="Responsibilities & focus area..."></textarea></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Create &amp; Assign Members</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
