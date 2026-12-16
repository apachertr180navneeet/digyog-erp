@extends('layouts.app')
@section('title', 'Time Tracking')
@section('subtitle', 'Monitor live running tasks grouped by project with category-based time thresholds.')

@section('actions')
  <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-check2-square me-1"></i>All Tasks
  </a>
  @if($emp)
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#manualTimeModal">
      <i class="bi bi-plus-lg me-1"></i>Manual Entry
    </button>
  @endif
@endsection

@section('content')
  @php
    $runningCount = $entries->where('is_running', true)->count();
    $delayCount = 0;
    $criticalCount = 0;
    $normalCount = 0;
    foreach ($entries as $item) {
      $cn = (int) ($item->cat_normal_mins ?? 0);
      $cd = (int) ($item->cat_delay_mins ?? 0);
      $em = $item->is_running
        ? ($item->started_at ? (int) \Carbon\Carbon::parse($item->started_at, 'UTC')->diffInMinutes(\Carbon\Carbon::now('UTC')) : 0)
        : (int) $item->duration_minutes;
      if ($cn > 0 && $cd > 0 && $em > $cd) {
        $criticalCount++;
      } elseif ($cn > 0 && $em > $cn) {
        $delayCount++;
      } else {
        $normalCount++;
      }
    }
    $groupedProjects = $entries->groupBy('project_id');
    $fmtShort = fn ($mins) => $mins >= 60 ? (intdiv($mins, 60) . 'h' . (($mins % 60) ? ' ' . ($mins % 60) . 'm' : '')) : ($mins . 'm');
  @endphp

  <!-- KPI Summary Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Running Now</div>
            <div class="kpi-value tabular-nums">{{ $runningCount }}</div>
          </div>
          <div class="kpi-icon success"><i class="bi bi-broadcast"></i></div>
        </div>
        <div class="kpi-meta">{{ $runningCount > 0 ? 'Active live timer(s)' : 'No active timers' }}</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Logged Today</div>
            <div class="kpi-value tabular-nums">{{ intdiv($stats['today_mins'], 60) }}h {{ $stats['today_mins'] % 60 }}m</div>
          </div>
          <div class="kpi-icon primary"><i class="bi bi-clock-fill"></i></div>
        </div>
        <div class="kpi-meta">{{ now()->setTimezone('Asia/Kolkata')->format('d M Y') }} (IST)</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">This Week</div>
            <div class="kpi-value tabular-nums">{{ intdiv($stats['week_mins'], 60) }}h {{ $stats['week_mins'] % 60 }}m</div>
          </div>
          <div class="kpi-icon info"><i class="bi bi-calendar-week-fill"></i></div>
        </div>
        <div class="kpi-meta">{{ $normalCount }} normal • {{ $groupedProjects->count() }} project(s)</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Delayed Entries</div>
            <div class="kpi-value tabular-nums {{ ($delayCount + $criticalCount) > 0 ? 'text-danger' : '' }}">{{ $delayCount + $criticalCount }}</div>
          </div>
          <div class="kpi-icon danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
        </div>
        <div class="kpi-meta">{{ $delayCount }} delay • {{ $criticalCount }} delay work</div>
      </div>
    </div>
  </div>

  <!-- Global Filter Toolbar -->
  <div class="card border-0 shadow-sm mb-3">
    <div class="p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:240px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" id="ttSearchInput" placeholder="Search project, task, employee...">
        </div>

        <div class="d-inline-flex align-items-center gap-1 p-1 rounded-3 border" id="ttTierFilter" style="background:rgba(148,163,184,0.08);">
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fw-600 fs-12 tt-seg-btn active" data-tier-filter="all">All</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fw-600 fs-12 tt-seg-btn d-inline-flex align-items-center gap-1" data-tier-filter="running">
            <span style="width:7px;height:7px;border-radius:50%;background:#16A34A;display:inline-block;"></span>Running
          </button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fw-600 fs-12 tt-seg-btn d-inline-flex align-items-center gap-1" data-tier-filter="normal">
            <span style="width:7px;height:7px;border-radius:50%;background:#2563EB;display:inline-block;"></span>Normal
          </button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fw-600 fs-12 tt-seg-btn d-inline-flex align-items-center gap-1" data-tier-filter="delay">
            <span style="width:7px;height:7px;border-radius:50%;background:#F87171;display:inline-block;"></span>Delay
          </button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fw-600 fs-12 tt-seg-btn d-inline-flex align-items-center gap-1" data-tier-filter="critical">
            <span style="width:7px;height:7px;border-radius:50%;background:#DC2626;display:inline-block;"></span>Delay Work
          </button>
        </div>

        <select class="form-select form-select-sm" id="ttProjectFilter" style="width:auto;min-width:155px;padding-right:2rem;">
          <option value="all">All Projects</option>
          @foreach($groupedProjects as $pid => $projGroup)
            @php $pf = $projGroup->first(); @endphp
            <option value="{{ $pid }}">{{ $pf->project_code }} — {{ $pf->project_name }}</option>
          @endforeach
        </select>

        <select class="form-select form-select-sm" id="ttStatusFilter" style="width:auto;min-width:136px;padding-right:2rem;">
          <option value="all">All Status</option>
          @foreach(['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed', 'On Hold'] as $st)
            <option value="{{ $st }}">{{ $st }}</option>
          @endforeach
        </select>

        <select class="form-select form-select-sm" id="ttSourceFilter" style="width:auto;min-width:128px;padding-right:2rem;">
          <option value="all">All Sources</option>
          <option value="Timer">Timer</option>
          <option value="Manual">Manual</option>
        </select>
      </div>

      <span class="badge-soft badge-soft-primary">
        <span id="ttVisibleCount">{{ $entries->count() }}</span> Entry(s) in <span id="ttVisibleProjCount">{{ $groupedProjects->count() }}</span> Project(s)
      </span>
    </div>
  </div>
  <style>
    #ttTierFilter .tt-seg-btn { color: var(--dyg-text-muted, #64748B); background: transparent; transition: all 0.15s ease; }
    #ttTierFilter .tt-seg-btn:hover { color: var(--dyg-text, #0F172A); }
    #ttTierFilter .tt-seg-btn.active { background: var(--dyg-surface, #FFFFFF); color: var(--dyg-text, #0F172A); box-shadow: 0 1px 3px rgba(15,23,42,0.1); }
    .tt-project-header { cursor: pointer; transition: background 0.15s ease; }
    .tt-project-header:hover { background: rgba(37,99,235,0.03); }
    .tt-project-header[aria-expanded="false"] .tt-chevron { transform: rotate(-90deg); }
    .tt-chevron { transition: transform 0.2s ease; }
  </style>

  <!-- Project-Grouped Task Time Cards -->
  @forelse($groupedProjects as $projectId => $projEntries)
    @php
      $first = $projEntries->first();
      $projRunning = $projEntries->where('is_running', true)->count();
      $projLoggedMins = (int) $projEntries->sum('duration_minutes');
      $projLoggedH = intdiv($projLoggedMins, 60);
      $projLoggedM = $projLoggedMins % 60;
      $collapseId = 'projGroup' . $projectId;
    @endphp
    <div class="card border-0 shadow-sm mb-3 overflow-hidden tt-project-card" data-project-id="{{ $projectId }}" data-project-text="{{ strtolower($first->project_code . ' ' . $first->project_name) }}">
      <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 tt-project-header"
           data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="true">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-chevron-down text-muted tt-chevron"></i>
          <span class="code-pill">{{ $first->project_code }}</span>
          <h6 class="fw-bold mb-0">{{ $first->project_name }}</h6>
          @if($projRunning > 0)
            <span class="badge-soft badge-soft-success fs-11"><i class="bi bi-record-fill me-1"></i>{{ $projRunning }} Running</span>
          @endif
        </div>
        <div class="d-flex align-items-center gap-2 fs-12">
          <span class="tbl-count-chip tabular-nums"><i class="bi bi-clock text-primary"></i>{{ $projLoggedH }}h {{ str_pad($projLoggedM, 2, '0', STR_PAD_LEFT) }}m</span>
          <span class="badge-soft badge-soft-secondary tabular-nums">{{ $projEntries->count() }} Task(s)</span>
        </div>
      </div>

      <div id="{{ $collapseId }}" class="collapse show">
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th style="width:46px;" class="text-center">#</th>
                <th style="width:118px;">Date</th>
                <th>Employee</th>
                <th>Task &amp; Category</th>
                <th style="min-width:210px;">Duration</th>
                <th style="width:145px;">Task Status</th>
                <th style="width:105px;">Source</th>
                <th class="text-end" style="width:76px;">Action</th>
              </tr>
            </thead>
            <tbody>
              @foreach($projEntries as $idx => $e)
                @php
                  $h = intdiv($e->duration_minutes, 60);
                  $m = $e->duration_minutes % 60;
                  $durText = $h . 'h ' . str_pad($m, 2, '0', STR_PAD_LEFT) . 'm';
                  $catNormal = isset($e->cat_normal_mins) ? (int) $e->cat_normal_mins : 0;
                  $catDelay = isset($e->cat_delay_mins) ? (int) $e->cat_delay_mins : 0;
                  $elapsedMins = $e->is_running
                    ? ($e->started_at ? (int) \Carbon\Carbon::parse($e->started_at, 'UTC')->diffInMinutes(\Carbon\Carbon::now('UTC')) : 0)
                    : (int) $e->duration_minutes;

                  $tier = 'normal';
                  if ($catNormal > 0 && $catDelay > 0 && $elapsedMins > $catDelay) {
                    $tier = 'critical';
                  } elseif ($catNormal > 0 && $elapsedMins > $catNormal) {
                    $tier = 'delay';
                  }

                  $rowStyle = '';
                  $barColor = '#2563EB';
                  if ($catNormal > 0) {
                    if ($tier === 'critical') {
                      $rowStyle = 'background:rgba(220,38,38,0.16);box-shadow:inset 4px 0 0 #DC2626;';
                      $barColor = '#DC2626';
                    } elseif ($tier === 'delay') {
                      $rowStyle = 'background:rgba(239,68,68,0.08);box-shadow:inset 4px 0 0 #F87171;';
                      $barColor = '#F87171';
                    } else {
                      $rowStyle = 'background:rgba(37,99,235,0.06);box-shadow:inset 4px 0 0 #2563EB;';
                      $barColor = '#2563EB';
                    }
                  }
                  $maxRef = $catDelay > 0 ? $catDelay : $catNormal;
                  $pct = $maxRef > 0 ? min(100, (int) round(($elapsedMins / $maxRef) * 100)) : 0;
                  $searchBlob = strtolower(trim($first->project_code . ' ' . $first->project_name . ' ' . $e->first_name . ' ' . $e->last_name . ' ' . ($e->task_code ?? '') . ' ' . ($e->task_title ?? '') . ' ' . ($e->category_name ?? '')));
                @endphp
                <tr class="tt-row"
                    data-tier="{{ $tier }}"
                    data-running="{{ $e->is_running ? '1' : '0' }}"
                    data-source="{{ $e->source }}"
                    data-task-status="{{ $e->task_status ?? '' }}"
                    data-search="{{ $searchBlob }}"
                    data-normal="{{ $catNormal }}"
                    data-delay="{{ $catDelay }}"
                    data-started="{{ $e->is_running && $e->started_at ? \Carbon\Carbon::parse($e->started_at, 'UTC')->toIso8601String() : '' }}"
                    style="{{ $rowStyle }}">
                  <td class="text-center text-muted fw-600 tabular-nums">{{ $loop->iteration }}</td>
                  <td class="fs-13 tabular-nums">
                    <div class="fw-600">{{ \Carbon\Carbon::parse($e->work_date)->format('d M Y') }}</div>
                    @if($e->started_at)
                      <div class="fs-11 text-muted">{{ \Carbon\Carbon::parse($e->started_at, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') }}</div>
                    @endif
                  </td>
                  <td>
                    <span class="d-inline-flex align-items-center gap-2">
                      <span class="avatar avatar-sm" style="background:{{ $e->avatar_color ?? '#2563EB' }};width:30px;height:30px;font-size:11px;">{{ strtoupper(substr($e->first_name,0,1).substr($e->last_name,0,1)) }}</span>
                      <span class="fw-600 fs-13">{{ $e->first_name }} {{ $e->last_name }}</span>
                    </span>
                  </td>
                  <td>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <span class="fw-600 fs-13">{{ $e->task_code ? $e->task_code . ' — ' . $e->task_title : ($e->notes ?? 'General work') }}</span>
                      @if(!empty($e->category_name))
                        <span class="badge rounded-pill fs-11 fw-600" style="background:{{ $e->cat_color ?? '#2563EB' }};color:#FFFFFF;padding:2px 8px;">{{ $e->category_name }}</span>
                      @endif
                    </div>
                  </td>
                  <td>
                    @if($e->is_running)
                      <span class="tt-status-badge badge rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 tabular-nums fs-11 fw-600"
                            style="background:rgba(37,99,235,0.12);color:#2563EB;">
                        <i class="bi bi-record-fill"></i>
                        <span class="tt-live-text">00:00:00</span>
                        <span class="tt-live-label"></span>
                      </span>
                    @else
                      @if($tier === 'critical')
                        <span class="badge bg-danger text-white rounded-pill px-2 py-1 tabular-nums fs-11 fw-600">{{ $durText }} • Delay Work</span>
                      @elseif($tier === 'delay')
                        <span class="badge rounded-pill px-2 py-1 tabular-nums fs-11 fw-600" style="background:rgba(239,68,68,0.14);color:#DC2626;">{{ $durText }} • Delay</span>
                      @elseif($catNormal > 0)
                        <span class="badge rounded-pill px-2 py-1 tabular-nums fs-11 fw-600" style="background:rgba(37,99,235,0.12);color:#2563EB;">{{ $durText }} • Normal</span>
                      @else
                        <span class="code-pill">{{ $durText }}</span>
                      @endif
                    @endif

                    @if($catNormal > 0)
                      <div class="mt-2">
                        <div class="progress" style="height:5px;background:rgba(148,163,184,0.22);border-radius:99px;">
                          <div class="progress-bar tt-progress-bar" style="width:{{ $pct }}%;background:{{ $barColor }};border-radius:99px;transition:width 0.6s ease, background 0.3s ease;"></div>
                        </div>
                        <div class="d-flex justify-content-between fs-10 text-muted mt-1 tabular-nums">
                          <span>Normal: {{ $fmtShort($catNormal) }}</span>
                          @if($catDelay > 0)
                            <span>Max: {{ $fmtShort($catDelay) }}</span>
                          @endif
                        </div>
                      </div>
                    @endif
                  </td>
                  <td>
                    @if($e->task_id)
                      <select class="form-select form-select-sm tt-task-status fw-600"
                              data-task-id="{{ $e->task_id }}"
                              data-prev="{{ $e->task_status ?? 'To Do' }}"
                              style="min-width:130px;padding-right:2rem;">
                        @foreach(['Backlog', 'To Do', 'In Progress', 'In Review', 'Testing', 'Completed', 'On Hold'] as $st)
                          <option value="{{ $st }}" @selected(($e->task_status ?? '') === $st)>{{ $st }}</option>
                        @endforeach
                      </select>
                    @else
                      <span class="text-muted fs-12">—</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge-soft badge-soft-{{ $e->source === 'Timer' ? 'primary' : 'secondary' }}">
                      <i class="bi bi-{{ $e->source === 'Timer' ? 'stopwatch' : 'pencil' }}"></i>{{ $e->source }}
                    </span>
                  </td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('time-tracking.destroy', $e->id) }}" data-confirm="Delete this time entry?">
                      @csrf @method('DELETE')
                      <button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @empty
    <div class="card border-0 shadow-sm">
      <div class="card-body text-center py-5">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
          <i class="bi bi-stopwatch fs-3"></i>
        </div>
        <h6 class="fw-bold mb-1">No time entries yet</h6>
        <p class="text-muted fs-13 mb-0">Move a task to <strong>In Progress</strong> to auto-start tracking or add a manual entry.</p>
      </div>
    </div>
  @endforelse

  <!-- Manual Entry Modal -->
  @if($emp)
  <div class="modal fade" id="manualTimeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('time-tracking.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Manual Time Entry</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-12">
              <label class="form-label required">Project</label>
              <select name="project_id" class="form-select" required>
                <option value="">Select project...</option>
                @foreach($projects as $p)
                  <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Task (Optional)</label>
              <select name="task_id" class="form-select">
                <option value="">No specific task</option>
                @foreach($tasks as $t)
                  <option value="{{ $t->id }}">{{ $t->code }} — {{ $t->title }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Work Date</label>
              <input type="date" name="work_date" class="form-control" value="{{ now()->setTimezone('Asia/Kolkata')->toDateString() }}" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Duration (Minutes)</label>
              <input type="number" name="duration_minutes" class="form-control" min="1" max="1440" placeholder="e.g. 90" required>
            </div>
            <div class="col-12">
              <label class="form-label">Notes</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="What did you work on?"></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save Entry</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  @endif
@endsection

@push('scripts')
<script>
  (function () {
    const formatSec = (sec) => {
      sec = Math.max(0, Math.floor(sec));
      const h = String(Math.floor(sec / 3600)).padStart(2, '0');
      const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
      const s = String(sec % 60).padStart(2, '0');
      return `${h}:${m}:${s}`;
    };

    const projectCards = Array.from(document.querySelectorAll('.tt-project-card'));
    const allRows = Array.from(document.querySelectorAll('tr.tt-row'));
    const filterBtns = document.querySelectorAll('#ttTierFilter button');
    const searchInput = document.getElementById('ttSearchInput');
    const projectFilter = document.getElementById('ttProjectFilter');
    const statusFilter = document.getElementById('ttStatusFilter');
    const sourceSelect = document.getElementById('ttSourceFilter');
    const countEl = document.getElementById('ttVisibleCount');
    const projCountEl = document.getElementById('ttVisibleProjCount');

    let currentTier = 'all';

    function applyFilters() {
      const q = (searchInput?.value || '').trim().toLowerCase();
      const projId = projectFilter?.value || 'all';
      const taskStatus = statusFilter?.value || 'all';
      const src = sourceSelect?.value || 'all';
      let visibleTotal = 0;
      let visibleProjects = 0;

      projectCards.forEach(card => {
        const matchProject = projId === 'all' || card.dataset.projectId === projId;
        const rows = Array.from(card.querySelectorAll('tr.tt-row'));
        let cardVisible = 0;
        rows.forEach(row => {
          const matchTier =
            currentTier === 'all' ||
            (currentTier === 'running' && row.dataset.running === '1') ||
            row.dataset.tier === currentTier;
          const matchSource = src === 'all' || row.dataset.source === src;
          const matchStatus = taskStatus === 'all' || row.dataset.taskStatus === taskStatus;
          const matchSearch = !q || (row.dataset.search || '').includes(q);
          const show = matchProject && matchTier && matchSource && matchStatus && matchSearch;
          row.style.display = show ? '' : 'none';
          if (show) { cardVisible++; visibleTotal++; }
        });
        card.style.display = cardVisible > 0 ? '' : 'none';
        if (cardVisible > 0) visibleProjects++;
      });

      if (countEl) countEl.textContent = visibleTotal;
      if (projCountEl) projCountEl.textContent = visibleProjects;
    }

    filterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        currentTier = btn.dataset.tierFilter || 'all';
        applyFilters();
      });
    });

    if (searchInput) searchInput.addEventListener('input', applyFilters);
    if (projectFilter) projectFilter.addEventListener('change', applyFilters);
    if (statusFilter) statusFilter.addEventListener('change', applyFilters);
    if (sourceSelect) sourceSelect.addEventListener('change', applyFilters);

    // Live Timer + Threshold Coloring + Progress Bar
    const runningRows = allRows.filter(r => r.dataset.running === '1' && r.dataset.started);
    if (runningRows.length) {
      const tick = () => {
        const now = Date.now();
        runningRows.forEach(row => {
          const startMs = Date.parse(row.dataset.started);
          if (isNaN(startMs)) return;
          const elapsedSec = (now - startMs) / 1000;
          const elapsedMins = elapsedSec / 60;
          const normal = parseInt(row.dataset.normal || '0', 10);
          const delay = parseInt(row.dataset.delay || '0', 10);

          const txt = row.querySelector('.tt-live-text');
          const badge = row.querySelector('.tt-status-badge');
          const labelEl = row.querySelector('.tt-live-label');
          const bar = row.querySelector('.tt-progress-bar');

          if (txt) txt.textContent = formatSec(elapsedSec);

          let barColor = '#2563EB';
          if (normal > 0 && delay > 0 && elapsedMins > delay) {
            row.dataset.tier = 'critical';
            row.style.background = 'rgba(220,38,38,0.16)';
            row.style.boxShadow = 'inset 4px 0 0 #DC2626';
            if (badge) { badge.style.background = '#DC2626'; badge.style.color = '#FFFFFF'; }
            if (labelEl) labelEl.textContent = '• Delay Work';
            barColor = '#DC2626';
          } else if (normal > 0 && elapsedMins > normal) {
            row.dataset.tier = 'delay';
            row.style.background = 'rgba(239,68,68,0.08)';
            row.style.boxShadow = 'inset 4px 0 0 #F87171';
            if (badge) { badge.style.background = 'rgba(239,68,68,0.14)'; badge.style.color = '#DC2626'; }
            if (labelEl) labelEl.textContent = '• Delay';
            barColor = '#F87171';
          } else {
            row.dataset.tier = 'normal';
            if (normal > 0) {
              row.style.background = 'rgba(37,99,235,0.06)';
              row.style.boxShadow = 'inset 4px 0 0 #2563EB';
            }
            if (badge) { badge.style.background = 'rgba(37,99,235,0.12)'; badge.style.color = '#2563EB'; }
            if (labelEl) labelEl.textContent = '• Normal';
            barColor = '#2563EB';
          }

          if (bar && normal > 0) {
            const maxRef = delay > 0 ? delay : normal;
            bar.style.width = `${Math.min(100, Math.round((elapsedMins / maxRef) * 100))}%`;
            bar.style.background = barColor;
          }
        });
      };

      tick();
      setInterval(tick, 1000);
    }
  })();

  // AJAX Task Status Change from Time Tracking
  document.addEventListener('change', function (e) {
    if (!e.target.matches('.tt-task-status')) return;
    const sel = e.target;
    const taskId = sel.dataset.taskId;
    const newStatus = sel.value;
    const prevStatus = sel.dataset.prev || '';
    if (!taskId || !newStatus) return;

    sel.disabled = true;
    fetch(`/tasks/${taskId}/status`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify({ status: newStatus })
    })
      .then(res => res.json())
      .then(data => {
        if (data && data.ok) {
          sel.dataset.prev = newStatus;
          window.swalToast?.('success', data.message || `Task updated to ${newStatus}.`);
          setTimeout(() => window.location.reload(), 700);
        } else {
          sel.value = prevStatus;
          window.swalToast?.('error', data?.message || 'Failed to update task status.');
        }
      })
      .catch(() => {
        sel.value = prevStatus;
        window.swalToast?.('error', 'Network error while updating status.');
      })
      .finally(() => {
        sel.disabled = false;
      });
  });
</script>
@endpush
