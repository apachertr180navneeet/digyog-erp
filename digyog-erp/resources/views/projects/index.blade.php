@extends('layouts.app')
@section('title', auth()->user()->roleSlug() === 'employee' ? 'My Project Progress' : 'Projects')
@section('subtitle', auth()->user()->roleSlug() === 'employee' ? 'Track progress on your assigned projects.' : 'Manage internal and client IT delivery projects, timelines, and budgets.')

@section('actions')
  @if(auth()->user()->hasPermission('projects.manage'))
    <a href="{{ route('projects.create') }}" class="btn btn-sm btn-primary">
      <i class="bi bi-folder-plus me-1"></i>New Project
    </a>
  @endif
@endsection

@section('content')
  @if(auth()->user()->roleSlug() === 'employee')
    @php
      $empActivePrjCount = $projects->where('status', '!=', 'Completed')->count();
      $empCompletedPrjCount = $projects->where('status', 'Completed')->count();
    @endphp
    @if($projects->isNotEmpty())
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" id="empPrjTabSection">
        <div class="nav prj-seg-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:4px;border-radius:10px;display:inline-flex;flex-wrap:wrap;gap:4px;">
          <button type="button" class="nav-link btn btn-sm border-0 active emp-prj-tab" data-filter="active" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Active <span class="badge rounded-pill bg-white text-primary ms-1 emp-prj-count" data-count-for="active">{{ $empActivePrjCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 emp-prj-tab" data-filter="completed" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 emp-prj-count" data-count-for="completed">{{ $empCompletedPrjCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 emp-prj-tab" data-filter="all" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 emp-prj-count" data-count-for="all">{{ $projects->count() }}</span>
          </button>
        </div>
      </div>
    @endif
    <!-- Clean Employee-Only Progress Cards (No management table / budget / actions) -->
    <div class="row g-3" id="empPrjGrid">
      @forelse($projects as $p)
        @php
          $stTone = match($p->status) {
            'Completed' => 'success',
            'In Progress' => 'primary',
            'On Hold' => 'warning',
            'Cancelled' => 'danger',
            default => 'secondary',
          };
          $empProjMembers = ($projectMembers ?? collect())->get($p->id, collect());
          $empPrjGroup = $p->status === 'Completed' ? 'completed' : 'active';
        @endphp
        <div class="col-xl-4 col-md-6 emp-prj-card" data-status-group="{{ $empPrjGroup }}" @if($empPrjGroup === 'completed') style="display:none;" @endif>
          <div class="card h-100 overflow-hidden">
            @if(!empty($p->image_path))
              <div style="height:130px;background:#FFFFFF;border-bottom:1px solid var(--dyg-border);display:flex;align-items:center;justify-content:center;padding:8px 12px;">
                <img src="{{ asset($p->image_path) }}" alt="{{ $p->name }}" style="max-width:100%;max-height:100%;object-fit:contain;">
              </div>
            @endif
            <div class="card-body d-flex flex-column justify-content-between gap-3">
              <div>
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                  <div>
                    <span class="code-pill mb-2">{{ $p->code }}</span>
                    <h5 class="fw-bold mb-0">
                      <a href="{{ route('tasks.index', ['project_id' => $p->id]) }}" class="text-body text-decoration-none">{{ $p->name }}</a>
                    </h5>
                  </div>
                  <span class="badge-soft badge-soft-{{ $stTone }}">{{ $p->status }}</span>
                </div>

                <div class="mb-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-12 fw-600 text-muted">Project Progress</span>
                    <strong class="fs-5 text-primary tabular-nums">{{ $p->progress_percent }}%</strong>
                  </div>
                  <div class="progress" style="height:10px;">
                    <div class="progress-bar bg-{{ $p->progress_percent == 100 ? 'success' : 'primary' }}" style="width:{{ $p->progress_percent }}%"></div>
                  </div>
                  @php $empCats = ($projectCategoryCounts ?? collect())->get($p->id, collect()); @endphp
                  @if($empCats->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1 mt-2">
                      @foreach($empCats as $cat)
                        <button type="button"
                                class="btn btn-sm border-0 rounded-pill py-0 px-2 fs-11 fw-600 prj-cat-trigger"
                                style="background:{{ $cat->color }}1A;color:{{ $cat->color }};border:1px solid {{ $cat->color }}40 !important;"
                                data-bs-toggle="modal"
                                data-bs-target="#projectTasksModal{{ $p->id }}"
                                data-open-category="{{ $cat->name }}"
                                title="View {{ $cat->name }} tasks ({{ $cat->completed }}/{{ $cat->total }} completed)">
                          <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:{{ $cat->color }};margin-right:3px;"></span>{{ $cat->name }}: {{ $cat->total }}
                        </button>
                      @endforeach
                    </div>
                  @endif
                </div>

                @if($empProjMembers->isNotEmpty())
                  <div>
                    <div class="fs-11 text-muted fw-600 mb-1"><i class="bi bi-people me-1"></i>Team Members</div>
                    <div class="d-flex flex-wrap gap-1">
                      @foreach($empProjMembers as $mem)
                        <span class="badge-soft badge-soft-secondary fs-11">{{ $mem->first_name }} {{ $mem->last_name }}</span>
                      @endforeach
                    </div>
                  </div>
                @endif
              </div>

              <div class="d-flex justify-content-between align-items-center pt-2 border-top fs-12 text-muted">
                <button type="button"
                        class="btn btn-link btn-sm p-0 text-primary fw-600 text-decoration-none prj-cat-trigger"
                        data-bs-toggle="modal"
                        data-bs-target="#projectTasksModal{{ $p->id }}"
                        data-open-category="all">
                  <i class="bi bi-check2-square me-1"></i>{{ $p->tasks_count }} task(s) <i class="bi bi-arrow-right ms-1"></i>
                </button>
                <div class="d-flex align-items-center gap-2">
                  @if(!empty($p->drive_link))
                    <a href="{{ $p->drive_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fs-11 fw-600">
                      <i class="bi bi-folder-symlink me-1"></i>Open Drive
                    </a>
                  @endif
                  @if($p->end_date)
                    <span><i class="bi bi-calendar-event me-1"></i>Due {{ \Carbon\Carbon::parse($p->end_date)->format('d-m-Y') }}</span>
                  @endif
                </div>
              </div>
            </div>
          </div>
        </div>
      @empty
        <div class="col-12">
          <div class="card">
            <div class="card-body text-center py-5">
              <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                <i class="bi bi-kanban fs-3"></i>
              </div>
              <h6 class="fw-bold mb-1">No projects assigned yet</h6>
              <p class="text-muted fs-13 mb-0">Once a project is assigned to you, its progress will appear here.</p>
            </div>
          </div>
        </div>
      @endforelse
      @if($projects->isNotEmpty())
        <div class="col-12 emp-prj-empty" style="display:none;">
          <div class="card">
            <div class="card-body text-center text-muted py-4">No projects in this tab.</div>
          </div>
        </div>
      @endif
    </div>
  @else
    <!-- Admin / Manager Full Portfolio View -->
    <div class="row g-3 mb-4" id="prjKpiFilterStrip">
      <div class="col-xl-3 col-sm-6">
        <div class="kpi-card prj-kpi-filter active" data-filter-status="all" style="cursor:pointer;box-shadow:0 0 0 2px #2563EB;">
          <div class="kpi-top">
            <div><div class="kpi-label">Total Projects</div><div class="kpi-value">{{ $stats['total'] }}</div></div>
            <div class="kpi-icon primary"><i class="bi bi-kanban-fill"></i></div>
          </div>
          <div class="kpi-meta">All portfolio entries</div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="kpi-card prj-kpi-filter" data-filter-status="In Progress" style="cursor:pointer;">
          <div class="kpi-top">
            <div><div class="kpi-label">In Progress</div><div class="kpi-value">{{ $stats['in_progress'] }}</div></div>
            <div class="kpi-icon info"><i class="bi bi-play-circle-fill"></i></div>
          </div>
          <div class="kpi-meta">Active delivery</div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="kpi-card prj-kpi-filter" data-filter-status="Completed" style="cursor:pointer;">
          <div class="kpi-top">
            <div><div class="kpi-label">Completed</div><div class="kpi-value">{{ $stats['completed'] }}</div></div>
            <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
          </div>
          <div class="kpi-meta">Delivered projects</div>
        </div>
      </div>
      <div class="col-xl-3 col-sm-6">
        <div class="kpi-card">
          <div class="kpi-top">
            <div><div class="kpi-label">Total Budget (₹)</div><div class="kpi-value">₹{{ number_format($stats['budget']) }}</div></div>
            <div class="kpi-icon warning"><i class="bi bi-currency-rupee"></i></div>
          </div>
          <div class="kpi-meta">Combined portfolio value</div>
        </div>
      </div>
    </div>

    @php
      $activePrjCount = $projects->where('status', '!=', 'Completed')->count();
      $completedPrjCount = $projects->where('status', 'Completed')->count();
      $defaultPrjTab = request('status') === 'Completed' ? 'completed' : (request('status') ? 'all' : 'active');
    @endphp
    @if($projects->isNotEmpty())
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" id="projectsTabSection">
        <div class="nav prj-seg-pills" role="tablist" style="background:rgba(15,23,42,0.05);padding:4px;border-radius:10px;display:inline-flex;flex-wrap:wrap;gap:4px;">
          <button type="button" class="nav-link btn btn-sm border-0 prj-status-tab {{ $defaultPrjTab === 'active' ? 'active' : '' }}" data-filter="active" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Active <span class="badge rounded-pill bg-white text-primary ms-1 prj-tab-count" data-count-for="active">{{ $activePrjCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 prj-status-tab {{ $defaultPrjTab === 'completed' ? 'active' : '' }}" data-filter="completed" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            Completed <span class="badge rounded-pill bg-success bg-opacity-10 text-success ms-1 prj-tab-count" data-count-for="completed">{{ $completedPrjCount }}</span>
          </button>
          <button type="button" class="nav-link btn btn-sm border-0 prj-status-tab {{ $defaultPrjTab === 'all' ? 'active' : '' }}" data-filter="all" style="border-radius:8px;padding:6px 14px;font-size:13px;font-weight:600;">
            All <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 prj-tab-count" data-count-for="all">{{ $projects->count() }}</span>
          </button>
        </div>
      </div>
    @endif

    <div class="card">
      <div class="table-toolbar">
        <form method="GET" action="{{ route('projects.index') }}" class="d-flex flex-wrap align-items-center gap-2 w-100">
          <div class="input-group input-group-sm" style="max-width:290px;">
            <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search code, project, client, stack...">
          </div>
          <select name="status" class="form-select form-select-sm" style="width:auto;min-width:145px;">
            <option value="">All Status</option>
            @foreach(['Planning', 'Not Started', 'In Progress', 'On Hold', 'Completed', 'Cancelled'] as $st)
              <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
            @endforeach
          </select>
          <select name="priority" class="form-select form-select-sm" style="width:auto;min-width:130px;">
            <option value="">All Priority</option>
            @foreach(['Low', 'Medium', 'High', 'Critical'] as $pr)
              <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ $pr }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-sm btn-primary">Filter</button>
          @if(request('q') || request('status') || request('priority'))
            <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
          @endif
          <div class="ms-lg-auto d-flex align-items-center gap-2">
            <div class="d-inline-flex align-items-center gap-1 p-1 rounded-3 border" id="prjViewToggle" style="background:rgba(148,163,184,0.08);">
              <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 prj-view-btn active" data-view="table" title="Table View">
                <i class="bi bi-table me-1"></i>Table
              </button>
              <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 prj-view-btn" data-view="card" title="Card View">
                <i class="bi bi-grid-3x3-gap me-1"></i>Cards
              </button>
            </div>
            <span class="badge-soft badge-soft-primary">{{ $projects->count() }} Project(s)</span>
          </div>
        </form>
      </div>
      <style>
        #prjViewToggle .prj-view-btn { color: var(--dyg-text-muted, #64748B); background: transparent; transition: all 0.15s ease; }
        #prjViewToggle .prj-view-btn.active { background: var(--dyg-surface, #FFFFFF); color: var(--dyg-text, #0F172A); box-shadow: 0 1px 3px rgba(15,23,42,0.1); }
      </style>

      <div id="projectsTableView" class="table-responsive">
        <table class="table table-erp">
          <thead>
            <tr>
              <th style="width:48px;" class="text-center">#</th>
              <th>Code</th>
              <th>Project &amp; Client</th>
              <th>Manager</th>
              <th>Timeline</th>
              <th>Progress</th>
              <th>Budget (₹)</th>
              <th>Priority</th>
              <th>Status</th>
              @if(auth()->user()->hasPermission('projects.manage'))
                <th class="text-end" style="width:110px;">Actions</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse($projects as $idx => $p)
              @php
                $stTone = match($p->status) {
                  'Completed' => 'success',
                  'In Progress' => 'primary',
                  'On Hold' => 'warning',
                  'Cancelled' => 'danger',
                  default => 'secondary',
                };
                $prTone = match($p->priority) {
                  'Critical' => 'danger',
                  'High' => 'warning',
                  'Medium' => 'info',
                  default => 'secondary',
                };
              @endphp
              @php
                $prjGroup = $p->status === 'Completed' ? 'completed' : 'active';
                $hidePrjInitial = ($defaultPrjTab !== 'all' && $prjGroup !== $defaultPrjTab);
              @endphp
              <tr data-prj-status="{{ $p->status }}" data-status-group="{{ $prjGroup }}" @if($hidePrjInitial) style="display:none;" @endif>
                <td class="text-center text-muted fw-600 tabular-nums prj-row-num">{{ $idx + 1 }}</td>
                <td><span class="code-pill">{{ $p->code }}</span></td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    @if(!empty($p->image_path))
                      <img src="{{ asset($p->image_path) }}" alt="{{ $p->name }}" class="rounded flex-shrink-0 border" style="width:36px;height:36px;object-fit:cover;">
                    @else
                      <span class="tbl-entity-icon"><i class="bi bi-kanban"></i></span>
                    @endif
                    <div>
                      <div class="fw-600 d-flex align-items-center gap-2" style="line-height:1.25;">
                        <span>{{ $p->name }}</span>
                        @if(!empty($p->drive_link))
                          <a href="{{ $p->drive_link }}" target="_blank" rel="noopener noreferrer" class="badge-soft badge-soft-info text-decoration-none fs-11" title="Open Drive Folder">
                            <i class="bi bi-folder-symlink me-1"></i>Drive
                          </a>
                        @endif
                      </div>
                      <div class="fs-11 text-muted">{{ $p->client_name }} @if($p->tech_stack) • {{ \Illuminate\Support\Str::limit($p->tech_stack, 28) }} @endif</div>
                      @php $members = ($projectMembers ?? collect())->get($p->id, collect()); @endphp
                      @if($members->isNotEmpty())
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                          @foreach($members->take(3) as $mem)
                            <span class="badge-soft badge-soft-secondary fs-10">{{ $mem->first_name }} {{ $mem->last_name }}</span>
                          @endforeach
                          @if($members->count() > 3)
                            <span class="badge-soft badge-soft-primary fs-10">+{{ $members->count() - 3 }}</span>
                          @endif
                        </div>
                      @endif
                    </div>
                  </div>
                </td>
                <td>
                  @if($p->manager_name)
                    <span class="d-inline-flex align-items-center gap-2">
                      <span class="avatar avatar-sm" style="background:#2563EB;width:26px;height:26px;font-size:10px;">{{ strtoupper(substr($p->manager_name, 0, 2)) }}</span>
                      <span class="fs-13">{{ $p->manager_name }}</span>
                    </span>
                  @else
                    <span class="d-inline-flex align-items-center gap-2">
                      <span class="avatar avatar-sm" style="background:#2563EB;width:26px;height:26px;font-size:10px;">AD</span>
                      <span class="fs-13 fw-600">Admin</span>
                    </span>
                  @endif
                </td>
                <td class="fs-12 tabular-nums">
                  <div>{{ \Carbon\Carbon::parse($p->start_date)->format('d-m-Y') }}</div>
                  <div class="text-muted">{{ $p->end_date ? '→ ' . \Carbon\Carbon::parse($p->end_date)->format('d-m-Y') : 'No deadline' }}</div>
                </td>
                <td style="min-width:170px;">
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <div class="progress flex-grow-1" style="height:6px;"><div class="progress-bar bg-{{ $p->progress_percent == 100 ? 'success' : 'primary' }}" style="width:{{ $p->progress_percent }}%"></div></div>
                    <span class="fs-12 fw-600 tabular-nums">{{ $p->progress_percent }}%</span>
                  </div>
                  <button type="button"
                          class="btn btn-link btn-sm p-0 fs-11 text-primary fw-600 text-decoration-none prj-cat-trigger"
                          data-bs-toggle="modal"
                          data-bs-target="#projectTasksModal{{ $p->id }}"
                          data-open-category="all">
                    {{ $p->tasks_count }} task(s)
                  </button>
                  @php $tblCats = ($projectCategoryCounts ?? collect())->get($p->id, collect()); @endphp
                  @if($tblCats->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1 mt-1">
                      @foreach($tblCats as $cat)
                        <button type="button"
                                class="btn btn-sm border-0 rounded-pill py-0 px-2 fs-10 fw-600 prj-cat-trigger"
                                style="background:{{ $cat->color }}1A;color:{{ $cat->color }};border:1px solid {{ $cat->color }}40 !important;"
                                data-bs-toggle="modal"
                                data-bs-target="#projectTasksModal{{ $p->id }}"
                                data-open-category="{{ $cat->name }}"
                                title="View {{ $cat->name }} tasks ({{ $cat->completed }}/{{ $cat->total }} completed)">
                          <span style="display:inline-block;width:5px;height:5px;border-radius:50%;background:{{ $cat->color }};margin-right:3px;"></span>{{ $cat->name }}: {{ $cat->total }}
                        </button>
                      @endforeach
                    </div>
                  @endif
                </td>
                <td class="fw-600 tabular-nums">₹{{ number_format($p->budget) }}</td>
                <td><span class="badge-soft badge-soft-{{ $prTone }}">{{ $p->priority }}</span></td>
                <td><span class="badge-soft badge-soft-{{ $stTone }}">{{ $p->status }}</span></td>
                @if(auth()->user()->hasPermission('projects.manage'))
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route('projects.edit', $p->id) }}" class="tbl-action-btn edit" title="Edit Project"><i class="bi bi-pencil"></i></a>
                      <form method="POST" action="{{ route('projects.destroy', $p->id) }}" data-confirm="Delete project {{ $p->name }}?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tbl-action-btn delete" title="Delete Project"><i class="bi bi-trash"></i></button>
                      </form>
                    </div>
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="10" class="text-center py-5">
                  <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                    <i class="bi bi-kanban fs-3"></i>
                  </div>
                  <h6 class="fw-bold mb-1">No projects found</h6>
                  <p class="text-muted fs-13 mb-3">Create your first project to track milestones, teams, tasks, and delivery progress.</p>
                  @if(auth()->user()->hasPermission('projects.manage'))
                    <a href="{{ route('projects.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-folder-plus me-1"></i>Create First Project</a>
                  @endif
                </td>
              </tr>
            @endforelse
            @if($projects->isNotEmpty())
              <tr class="prj-empty-filter-row" style="display:none;">
                <td colspan="10" class="text-center text-muted py-4">No projects in this tab.</td>
              </tr>
            @endif
          </tbody>
        </table>
      </div>

      <div id="projectsCardView" class="p-3 d-none">
        <style>
          .prj-grid-card { border-radius: 14px; overflow: hidden; border: 1px solid var(--dyg-border); transition: transform 0.18s ease, box-shadow 0.18s ease; }
          .prj-grid-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important; }
          .prj-card-cover { height: 145px; background: #FFFFFF; overflow: hidden; border-bottom: 1px solid var(--dyg-border); display: flex; align-items: center; justify-content: center; padding: 8px 12px; }
          .prj-card-cover img { max-width: 100%; max-height: 100%; width: auto; height: auto; object-fit: contain; }
          .prj-card-top { padding: 10px 14px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--dyg-border); }
        </style>
        <div class="row g-3">
          @forelse($projects as $p)
            @php
              $stTone = match($p->status) {
                'Completed' => 'success',
                'In Progress' => 'primary',
                'On Hold' => 'warning',
                'Cancelled' => 'danger',
                default => 'secondary',
              };
              $prTone = match($p->priority) {
                'Critical' => 'danger',
                'High' => 'warning',
                'Medium' => 'info',
                default => 'secondary',
              };
              $coverGrad = match($p->status) {
                'Completed' => 'linear-gradient(135deg, #064E3B 0%, #059669 100%)',
                'On Hold' => 'linear-gradient(135deg, #78350F 0%, #D97706 100%)',
                'Cancelled' => 'linear-gradient(135deg, #7F1D1D 0%, #DC2626 100%)',
                default => 'linear-gradient(135deg, #1E293B 0%, #1E3A8A 55%, #2563EB 100%)',
              };
            @endphp
            @php
              $cardPrjGroup = $p->status === 'Completed' ? 'completed' : 'active';
              $hideCardInitial = ($defaultPrjTab !== 'all' && $cardPrjGroup !== $defaultPrjTab);
            @endphp
            <div class="col-xl-4 col-md-6" data-ajax-item data-prj-status="{{ $p->status }}" data-status-group="{{ $cardPrjGroup }}" @if($hideCardInitial) style="display:none;" @endif>
              <div class="card h-100 prj-grid-card shadow-sm">
                <div class="prj-card-top" style="{{ empty($p->image_path) ? 'background:' . $coverGrad . ';border-bottom:none;' : 'background:var(--dyg-surface-alt);' }}">
                  <span class="badge rounded-pill px-2 py-1 fw-600 fs-11" style="background:rgba(255,255,255,0.94);color:#0F172A;border:1px solid var(--dyg-border);">{{ $p->code }}</span>
                  <div class="d-flex align-items-center gap-1">
                    <span class="badge-soft badge-soft-{{ $prTone }}" style="background:rgba(255,255,255,0.94);">{{ $p->priority }}</span>
                    <span class="badge-soft badge-soft-{{ $stTone }}" style="background:rgba(255,255,255,0.94);">{{ $p->status }}</span>
                  </div>
                </div>
                @if(!empty($p->image_path))
                  <div class="prj-card-cover">
                    <img src="{{ asset($p->image_path) }}" alt="{{ $p->name }}">
                  </div>
                @endif

                <div class="card-body d-flex flex-column justify-content-between gap-3 p-3">
                  <div>
                    <h6 class="fw-bold mb-1 fs-15" style="line-height:1.3;">{{ $p->name }}</h6>
                    @if($p->client_name || $p->tech_stack)
                      <div class="fs-12 text-muted mb-3">
                        @if($p->client_name && $p->client_name !== $p->name)
                          <i class="bi bi-building me-1"></i>{{ $p->client_name }}
                        @endif
                        @if($p->tech_stack)
                          <span class="ms-1 text-primary fw-500">• {{ \Illuminate\Support\Str::limit($p->tech_stack, 30) }}</span>
                        @endif
                      </div>
                    @else
                      <div class="mb-2"></div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                      <button type="button"
                              class="btn btn-link btn-sm p-0 text-muted text-decoration-none prj-cat-trigger"
                              data-bs-toggle="modal"
                              data-bs-target="#projectTasksModal{{ $p->id }}"
                              data-open-category="all">
                        <i class="bi bi-check2-square me-1"></i>Progress (<span class="text-primary fw-600">{{ $p->tasks_count }} tasks</span>)
                      </button>
                      <span class="fw-bold tabular-nums">{{ $p->progress_percent }}%</span>
                    </div>
                    <div class="progress mb-2" style="height:7px;border-radius:99px;">
                      <div class="progress-bar bg-{{ $p->progress_percent == 100 ? 'success' : 'primary' }}" style="width:{{ $p->progress_percent }}%;border-radius:99px;"></div>
                    </div>
                    @php $cardCats = ($projectCategoryCounts ?? collect())->get($p->id, collect()); @endphp
                    @if($cardCats->isNotEmpty())
                      <div class="d-flex flex-wrap gap-1 mb-3">
                        @foreach($cardCats as $cat)
                          <button type="button"
                                  class="btn btn-sm border-0 rounded-pill py-0 px-2 fs-10 fw-600 prj-cat-trigger"
                                  style="background:{{ $cat->color }}1A;color:{{ $cat->color }};border:1px solid {{ $cat->color }}40 !important;"
                                  data-bs-toggle="modal"
                                  data-bs-target="#projectTasksModal{{ $p->id }}"
                                  data-open-category="{{ $cat->name }}"
                                  title="View {{ $cat->name }} tasks ({{ $cat->completed }}/{{ $cat->total }} completed)">
                            <span style="display:inline-block;width:5px;height:5px;border-radius:50%;background:{{ $cat->color }};margin-right:3px;"></span>{{ $cat->name }}: {{ $cat->total }}
                          </button>
                        @endforeach
                      </div>
                    @else
                      <div class="mb-2"></div>
                    @endif

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                      <span class="d-inline-flex align-items-center gap-2 fs-12">
                        <span class="avatar avatar-sm" style="background:#2563EB;width:24px;height:24px;font-size:10px;">{{ $p->manager_name ? strtoupper(substr($p->manager_name, 0, 2)) : 'AD' }}</span>
                        <span class="fw-600">{{ $p->manager_name ?? 'Admin' }}</span>
                      </span>
                      @if(!empty($p->drive_link))
                        <a href="{{ $p->drive_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 fs-11 fw-600">
                          <i class="bi bi-folder-symlink me-1"></i>Open Drive
                        </a>
                      @endif
                    </div>
                    @php $cardMembers = ($projectMembers ?? collect())->get($p->id, collect()); @endphp
                    @if($cardMembers->isNotEmpty())
                      <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                        @foreach($cardMembers->take(4) as $mem)
                          <span class="badge-soft badge-soft-secondary fs-10">{{ $mem->first_name }} {{ $mem->last_name }}</span>
                        @endforeach
                        @if($cardMembers->count() > 4)
                          <span class="badge-soft badge-soft-primary fs-10">+{{ $cardMembers->count() - 4 }} more</span>
                        @endif
                      </div>
                    @endif
                  </div>

                  <div class="pt-2 border-top d-flex justify-content-between align-items-center gap-2">
                    <div class="fs-12">
                      <div class="fw-bold tabular-nums">₹{{ number_format($p->budget) }}</div>
                      <div class="fs-11 text-muted"><i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::parse($p->start_date)->format('d M Y') }}{{ $p->end_date ? ' → ' . \Carbon\Carbon::parse($p->end_date)->format('d M Y') : '' }}</div>
                    </div>
                    @if(auth()->user()->hasPermission('projects.manage'))
                      <div class="d-inline-flex gap-1">
                        <a href="{{ route('projects.edit', $p->id) }}" class="tbl-action-btn edit" title="Edit Project"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('projects.destroy', $p->id) }}" data-confirm="Delete project {{ $p->name }}?">
                          @csrf @method('DELETE')
                          <button type="submit" class="tbl-action-btn delete" title="Delete Project"><i class="bi bi-trash"></i></button>
                        </form>
                      </div>
                    @endif
                  </div>
                </div>
              </div>
            </div>
          @empty
            <div class="col-12 text-center py-5">
              <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                <i class="bi bi-kanban fs-3"></i>
              </div>
              <h6 class="fw-bold mb-1">No projects found</h6>
              <p class="text-muted fs-13 mb-3">Create your first project to track milestones, teams, tasks, and delivery progress.</p>
              @if(auth()->user()->hasPermission('projects.manage'))
                <a href="{{ route('projects.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-folder-plus me-1"></i>Create First Project</a>
              @endif
            </div>
          @endforelse
          @if($projects->isNotEmpty())
            <div class="col-12 prj-empty-card-row" style="display:none;">
              <div class="text-center text-muted py-4">No projects in this tab.</div>
            </div>
          @endif
        </div>
      </div>

      <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 fs-12 text-muted">
        <span>Showing <strong class="text-body">{{ $projects->count() }}</strong> project(s)</span>
        <span>Dates in DD-MM-YYYY • Budget in INR (₹)</span>
      </div>
    </div>
  @endif

  <!-- Project Task Category Breakdown & Task List Modals -->
  @foreach($projects as $p)
    @php
      $modalTasks = ($projectTasksByProject ?? collect())->get($p->id, collect());
      $modalCats = ($projectCategoryCounts ?? collect())->get($p->id, collect());
      $modalDoneCount = $modalTasks->where('status', 'Completed')->count();
      $modalActiveCount = $modalTasks->count() - $modalDoneCount;
    @endphp
    <div class="modal fade prj-tasks-modal" id="projectTasksModal{{ $p->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <h6 class="modal-title fw-bold mb-1">
                <span class="code-pill me-2">{{ $p->code }}</span>{{ $p->name }}
              </h6>
              <div class="fs-12 text-muted d-flex flex-wrap gap-2">
                <span>Total: <strong>{{ $modalTasks->count() }}</strong></span>
                <span>• Active: <strong class="text-primary">{{ $modalActiveCount }}</strong></span>
                <span>• Completed: <strong class="text-success">{{ $modalDoneCount }}</strong></span>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>

          <div class="modal-body">
            @if($modalTasks->isNotEmpty())
              <!-- Category-wise Count Filter Pills -->
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-1 prj-modal-cat-bar">
                  <button type="button" class="btn btn-sm btn-primary rounded-pill py-1 px-3 fs-12 fw-600 prj-modal-cat-btn active" data-cat="all">
                    All Categories <span class="badge rounded-pill bg-white text-primary ms-1">{{ $modalTasks->count() }}</span>
                  </button>
                  @foreach($modalCats as $mc)
                    <button type="button"
                            class="btn btn-sm rounded-pill py-1 px-3 fs-12 fw-600 prj-modal-cat-btn"
                            style="background:{{ $mc->color }}1A;color:{{ $mc->color }};border:1px solid {{ $mc->color }}50;"
                            data-cat="{{ $mc->name }}"
                            data-cat-color="{{ $mc->color }}">
                      <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:{{ $mc->color }};margin-right:4px;"></span>
                      {{ $mc->name }}
                      <span class="badge rounded-pill ms-1" style="background:{{ $mc->color }};color:#fff;">{{ $mc->total }}</span>
                    </button>
                  @endforeach
                </div>

                <div class="nav prj-modal-status-bar" style="background:rgba(15,23,42,0.05);padding:3px;border-radius:8px;display:inline-flex;gap:2px;">
                  <button type="button" class="nav-link btn btn-sm border-0 active prj-modal-status-btn" data-status="all" style="border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;background:#2563EB;color:#fff;">All</button>
                  <button type="button" class="nav-link btn btn-sm border-0 prj-modal-status-btn" data-status="active" style="border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;color:#475569;">Active</button>
                  <button type="button" class="nav-link btn btn-sm border-0 prj-modal-status-btn" data-status="completed" style="border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;color:#475569;">Completed</button>
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center mb-2 fs-12 text-muted">
                <span>Showing <strong class="text-body prj-modal-vis-count">{{ $modalTasks->count() }}</strong> task(s)</span>
              </div>

              <div class="table-responsive border rounded">
                <table class="table table-erp mb-0">
                  <thead>
                    <tr>
                      <th style="width:42px;" class="text-center">#</th>
                      <th style="width:92px;">Code</th>
                      <th>Task</th>
                      <th>Category</th>
                      <th>Assignee</th>
                      <th>Priority</th>
                      <th>Timeline</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($modalTasks as $mt)
                      @php
                        $mtCatName = $mt->category_name ?: 'Uncategorized';
                        $mtCatColor = $mt->category_color ?: '#64748B';
                        $mtGroup = $mt->status === 'Completed' ? 'completed' : 'active';
                        $mtStTone = match($mt->status) {
                          'Completed' => 'success', 'Overdue' => 'danger', 'In Progress' => 'primary',
                          'In Review' => 'warning', 'Testing' => 'info', default => 'secondary',
                        };
                        $mtPrTone = match($mt->priority) {
                          'Critical' => 'danger', 'High' => 'warning', 'Medium' => 'info', default => 'secondary',
                        };
                        $mtCreatedIst = !empty($mt->created_at) ? \Carbon\Carbon::parse($mt->created_at, 'UTC')->setTimezone('Asia/Kolkata') : null;
                        $mtAssignedLabel = (!empty($mt->start_date) && $mtCreatedIst && $mtCreatedIst->toDateString() === \Carbon\Carbon::parse($mt->start_date)->toDateString())
                          ? $mtCreatedIst->format('d-m-Y, h:i A')
                          : (!empty($mt->start_date) ? \Carbon\Carbon::parse($mt->start_date)->format('d-m-Y') : ($mtCreatedIst ? $mtCreatedIst->format('d-m-Y, h:i A') : null));
                        $mtCompletedRaw = $mt->status === 'Completed' ? ($mt->completed_at ?? $mt->updated_at ?? null) : null;
                        $mtCompletedLabel = $mtCompletedRaw ? \Carbon\Carbon::parse($mtCompletedRaw, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y, h:i A') : null;
                      @endphp
                      <tr class="prj-modal-task-row" data-cat="{{ $mtCatName }}" data-status-group="{{ $mtGroup }}">
                        <td class="text-center text-muted tabular-nums prj-modal-row-num">{{ $loop->iteration }}</td>
                        <td><a href="{{ route('tasks.show', $mt->id) }}" class="code-pill text-decoration-none">{{ $mt->code }}</a></td>
                        <td class="fw-600 fs-13">
                          <a href="{{ route('tasks.show', $mt->id) }}" class="text-body text-decoration-none">{{ $mt->title }}</a>
                          @if(!empty($mt->drive_links))
                            <div class="d-flex flex-wrap gap-1 mt-1">
                              @include('freelancers.partials.drive-links-badges', ['item' => $mt])
                            </div>
                          @endif
                        </td>
                        <td>
                          <span class="badge rounded-pill" style="background:{{ $mtCatColor }};color:#fff;font-size:11px;padding:3px 9px;">{{ $mtCatName }}</span>
                        </td>
                        <td class="fs-12">{{ $mt->assignee_name ?: 'Unassigned' }}</td>
                        <td><span class="badge-soft badge-soft-{{ $mtPrTone }}">{{ $mt->priority }}</span></td>
                        <td class="fs-11 tabular-nums">
                          @if($mt->due_date)<div class="fw-600">Due: {{ \Carbon\Carbon::parse($mt->due_date)->format('d-m-Y') }}</div>@endif
                          @if($mtAssignedLabel)<div class="text-muted">Assigned: {{ $mtAssignedLabel }}</div>@endif
                          @if($mtCompletedLabel)<div class="text-success fw-600">Completed: {{ $mtCompletedLabel }}</div>@endif
                          @if(!$mt->due_date && !$mtAssignedLabel && !$mtCompletedLabel)<span class="text-muted">—</span>@endif
                        </td>
                        <td><span class="badge-soft badge-soft-{{ $mtStTone }}">{{ $mt->status }}</span></td>
                      </tr>
                    @endforeach
                    <tr class="prj-modal-empty-row" style="display:none;">
                      <td colspan="8" class="text-center text-muted py-4">No tasks match the selected category and status.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            @else
              <div class="text-center text-muted py-5">
                <i class="bi bi-check2-square fs-1 d-block mb-2 opacity-50"></i>
                No tasks have been added to this project yet.
              </div>
            @endif
          </div>

          <div class="modal-footer d-flex justify-content-between">
            <a href="{{ route('tasks.index', ['project_id' => $p->id]) }}" class="btn btn-sm btn-outline-primary">
              <i class="bi bi-box-arrow-up-right me-1"></i>Open in Tasks Page
            </a>
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>
  @endforeach
@endsection

@push('scripts')
<script>
  (function () {
    // Employee-only Active / Completed / All tabs
    const empTabSec = document.getElementById('empPrjTabSection');
    if (empTabSec) {
      const empCards = Array.from(document.querySelectorAll('#empPrjGrid .emp-prj-card'));
      const empEmpty = document.querySelector('#empPrjGrid .emp-prj-empty');
      const empBtns = Array.from(empTabSec.querySelectorAll('.emp-prj-tab'));

      function applyEmpPrjTab(filter) {
        let visible = 0;
        empCards.forEach(c => {
          const ok = filter === 'all' || c.dataset.statusGroup === filter;
          c.style.display = ok ? '' : 'none';
          if (ok) visible++;
        });
        if (empEmpty) empEmpty.style.display = (empCards.length > 0 && visible === 0) ? '' : 'none';
        empBtns.forEach(btn => {
          const isActive = btn.dataset.filter === filter;
          btn.classList.toggle('active', isActive);
          btn.style.background = isActive ? '#2563EB' : 'transparent';
          btn.style.color = isActive ? '#fff' : '#475569';
          btn.style.boxShadow = isActive ? '0 2px 8px rgba(37, 99, 235, 0.25)' : 'none';
          const badge = btn.querySelector('.emp-prj-count');
          if (badge) {
            badge.className = isActive
              ? 'badge rounded-pill bg-white text-primary ms-1 emp-prj-count'
              : (btn.dataset.filter === 'completed'
                ? 'badge rounded-pill bg-success bg-opacity-10 text-success ms-1 emp-prj-count'
                : 'badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 emp-prj-count');
          }
        });
      }

      applyEmpPrjTab('active');
      empBtns.forEach(btn => btn.addEventListener('click', () => applyEmpPrjTab(btn.dataset.filter || 'active')));
    }

    const STORAGE_KEY = 'digyog_projects_view';
    const tableEl = document.getElementById('projectsTableView');
    const cardEl = document.getElementById('projectsCardView');
    const btns = document.querySelectorAll('#prjViewToggle .prj-view-btn');
    if (!tableEl || !cardEl || !btns.length) return;

    function setView(mode) {
      const isCard = mode === 'card';
      tableEl.classList.toggle('d-none', isCard);
      cardEl.classList.toggle('d-none', !isCard);
      btns.forEach(b => b.classList.toggle('active', b.dataset.view === mode));
      localStorage.setItem(STORAGE_KEY, mode);
    }

    setView(localStorage.getItem(STORAGE_KEY) === 'card' ? 'card' : 'table');
    btns.forEach(b => b.addEventListener('click', () => setView(b.dataset.view)));

    // Clickable KPI Cards & Active/Completed/All Tabs filter projects in both Table & Cards views
    const kpiCards = document.querySelectorAll('#prjKpiFilterStrip .prj-kpi-filter');
    const tabButtons = Array.from(document.querySelectorAll('#projectsTabSection .prj-status-tab'));
    const tableRows = Array.from(document.querySelectorAll('#projectsTableView tbody tr[data-prj-status]'));
    const gridCards = Array.from(document.querySelectorAll('#projectsCardView [data-prj-status]'));
    const emptyRow = document.querySelector('#projectsTableView tbody tr.prj-empty-filter-row');
    const emptyCard = document.querySelector('#projectsCardView .prj-empty-card-row');
    const countPill = document.querySelector('.table-toolbar .badge-soft-primary');
    const footerStrong = document.querySelector('.card-footer strong');

    function updatePrjTabButtons(activeFilter) {
      tabButtons.forEach(btn => {
        const isActive = btn.dataset.filter === activeFilter;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#2563EB' : 'transparent';
        btn.style.color = isActive ? '#fff' : '#475569';
        btn.style.boxShadow = isActive ? '0 2px 8px rgba(37, 99, 235, 0.25)' : 'none';
        const badge = btn.querySelector('.prj-tab-count');
        if (badge) {
          badge.className = isActive
            ? 'badge rounded-pill bg-white text-primary ms-1 prj-tab-count'
            : (btn.dataset.filter === 'completed'
              ? 'badge rounded-pill bg-success bg-opacity-10 text-success ms-1 prj-tab-count'
              : 'badge rounded-pill bg-secondary bg-opacity-10 text-secondary ms-1 prj-tab-count');
        }
      });
    }

    function applyPrjFilter(filterMode, isExactStatus = false) {
      let visible = 0;
      tableRows.forEach(r => {
        const ok = isExactStatus
          ? (filterMode === 'all' || r.dataset.prjStatus === filterMode)
          : (filterMode === 'all' || r.dataset.statusGroup === filterMode);
        r.style.display = ok ? '' : 'none';
        if (ok) {
          visible++;
          const numCell = r.querySelector('.prj-row-num');
          if (numCell) numCell.textContent = String(visible);
        }
      });
      gridCards.forEach(g => {
        const ok = isExactStatus
          ? (filterMode === 'all' || g.dataset.prjStatus === filterMode)
          : (filterMode === 'all' || g.dataset.statusGroup === filterMode);
        g.style.display = ok ? '' : 'none';
      });

      if (emptyRow) emptyRow.style.display = (tableRows.length > 0 && visible === 0) ? '' : 'none';
      if (emptyCard) emptyCard.style.display = (gridCards.length > 0 && visible === 0) ? '' : 'none';
      if (countPill) countPill.textContent = visible + ' Project(s)';
      if (footerStrong) footerStrong.textContent = String(visible);

      if (!isExactStatus) {
        updatePrjTabButtons(filterMode);
      } else {
        updatePrjTabButtons(filterMode === 'Completed' ? 'completed' : 'all');
      }
    }

    if (tabButtons.length) {
      const initialBtn = tabButtons.find(b => b.classList.contains('active'));
      applyPrjFilter(initialBtn?.dataset.filter || 'active', false);

      tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
          kpiCards.forEach(c => {
            c.classList.remove('active');
            c.style.boxShadow = '';
          });
          applyPrjFilter(btn.dataset.filter || 'active', false);
        });
      });
    }

    kpiCards.forEach(card => {
      card.addEventListener('click', () => {
        const st = card.dataset.filterStatus;
        kpiCards.forEach(c => {
          c.classList.remove('active');
          c.style.boxShadow = '';
        });
        card.classList.add('active');
        card.style.boxShadow = '0 0 0 2px #2563EB';
        applyPrjFilter(st, true);
      });
    });
  })();

  // Project Task Category Modal: category-wise & status filtering + preselect clicked category chip
  (function () {
    function applyModalFilter(modalEl, catVal, statusVal) {
      if (!modalEl) return;
      const rows = modalEl.querySelectorAll('tbody tr.prj-modal-task-row');
      const emptyRow = modalEl.querySelector('tbody tr.prj-modal-empty-row');
      const countEl = modalEl.querySelector('.prj-modal-vis-count');
      let visible = 0;

      rows.forEach(row => {
        const matchCat = catVal === 'all' || row.dataset.cat === catVal;
        const matchStatus = statusVal === 'all' || row.dataset.statusGroup === statusVal;
        const show = matchCat && matchStatus;
        row.style.display = show ? '' : 'none';
        if (show) {
          visible++;
          const numCell = row.querySelector('.prj-modal-row-num');
          if (numCell) numCell.textContent = String(visible);
        }
      });

      if (emptyRow) emptyRow.style.display = (rows.length > 0 && visible === 0) ? '' : 'none';
      if (countEl) countEl.textContent = String(visible);

      modalEl.dataset.activeCat = catVal;
      modalEl.dataset.activeStatus = statusVal;

      modalEl.querySelectorAll('.prj-modal-cat-btn').forEach(btn => {
        const isActive = btn.dataset.cat === catVal;
        btn.classList.toggle('active', isActive);
        if (btn.dataset.cat === 'all') {
          btn.classList.toggle('btn-primary', isActive);
          btn.classList.toggle('btn-outline-secondary', !isActive);
        } else {
          const c = btn.dataset.catColor || '#2563EB';
          btn.style.background = isActive ? c : c + '1A';
          btn.style.color = isActive ? '#FFFFFF' : c;
          const badge = btn.querySelector('.badge');
          if (badge) {
            badge.style.background = isActive ? 'rgba(255,255,255,0.28)' : c;
            badge.style.color = '#FFFFFF';
          }
        }
      });

      modalEl.querySelectorAll('.prj-modal-status-btn').forEach(btn => {
        const isActive = btn.dataset.status === statusVal;
        btn.classList.toggle('active', isActive);
        btn.style.background = isActive ? '#2563EB' : 'transparent';
        btn.style.color = isActive ? '#FFFFFF' : '#475569';
      });
    }

    document.addEventListener('click', function (e) {
      const trigger = e.target.closest('.prj-cat-trigger');
      if (trigger) {
        const targetSel = trigger.getAttribute('data-bs-target');
        const modalEl = targetSel ? document.querySelector(targetSel) : null;
        if (modalEl) {
          applyModalFilter(modalEl, trigger.dataset.openCategory || 'all', 'all');
        }
        return;
      }

      const catBtn = e.target.closest('.prj-modal-cat-btn');
      if (catBtn) {
        const modalEl = catBtn.closest('.prj-tasks-modal');
        applyModalFilter(modalEl, catBtn.dataset.cat || 'all', modalEl?.dataset.activeStatus || 'all');
        return;
      }

      const stBtn = e.target.closest('.prj-modal-status-btn');
      if (stBtn) {
        const modalEl = stBtn.closest('.prj-tasks-modal');
        applyModalFilter(modalEl, modalEl?.dataset.activeCat || 'all', stBtn.dataset.status || 'all');
      }
    });
  })();
</script>
@endpush
