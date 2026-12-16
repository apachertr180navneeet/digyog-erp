@extends('layouts.app')
@section('title', 'Time Tracking')
@section('subtitle', 'Track work hours with a single active timer per employee and manual timesheet logs.')

@section('actions')
  @if($emp)
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#manualTimeModal">
      <i class="bi bi-plus-lg me-1"></i>Manual Entry
    </button>
  @endif
@endsection

@section('content')
  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Logged Today</div>
            <div class="kpi-value">{{ intdiv($stats['today_mins'], 60) }}h {{ $stats['today_mins'] % 60 }}m</div>
          </div>
          <div class="kpi-icon primary"><i class="bi bi-clock-fill"></i></div>
        </div>
        <div class="kpi-meta">{{ now()->setTimezone('Asia/Kolkata')->format('d-m-Y') }}</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">This Week</div>
            <div class="kpi-value">{{ intdiv($stats['week_mins'], 60) }}h {{ $stats['week_mins'] % 60 }}m</div>
          </div>
          <div class="kpi-icon success"><i class="bi bi-calendar-week-fill"></i></div>
        </div>
        <div class="kpi-meta">Mon – Sun total</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Billable Entries</div>
            <div class="kpi-value">{{ $stats['billable_count'] }}</div>
          </div>
          <div class="kpi-icon info"><i class="bi bi-currency-rupee"></i></div>
        </div>
        <div class="kpi-meta">Across all logs</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div>
            <div class="kpi-label">Pending Approval</div>
            <div class="kpi-value">{{ $stats['pending_count'] }}</div>
          </div>
          <div class="kpi-icon warning"><i class="bi bi-hourglass-split"></i></div>
        </div>
        <div class="kpi-meta">Awaiting manager review</div>
      </div>
    </div>
  </div>

  <!-- Time Entries DataGrid -->
  <div class="card">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:250px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search employee, project, task..." data-table-search="timeTbl">
        </div>
        <select class="form-select form-select-sm" style="width:auto;" data-table-filter="timeTbl">
          <option value="all">All Sources</option>
          <option value="Timer">Timer</option>
          <option value="Manual">Manual</option>
        </select>
      </div>
      <span class="badge-soft badge-soft-primary"><span data-table-count="timeTbl">{{ $entries->count() }}</span> Entry(s)</span>
    </div>

    <div class="table-responsive">
      <table class="table table-erp" id="timeTbl">
        <thead>
          <tr>
            <th style="width:46px;" class="text-center">#</th>
            <th>Date</th>
            <th>Employee</th>
            <th>Project &amp; Task</th>
            <th>Duration</th>
            <th>Source</th>
            <th class="text-end" style="width:80px;">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($entries as $idx => $e)
            @php
              $h = intdiv($e->duration_minutes, 60);
              $m = $e->duration_minutes % 60;
            @endphp
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td class="fs-13 tabular-nums">{{ \Carbon\Carbon::parse($e->work_date)->format('d-m-Y') }}</td>
              <td>
                <span class="d-inline-flex align-items-center gap-2">
                  <span class="avatar avatar-sm" style="background:{{ $e->avatar_color ?? '#2563EB' }};width:26px;height:26px;font-size:10px;">{{ strtoupper(substr($e->first_name,0,1).substr($e->last_name,0,1)) }}</span>
                  <span class="fw-600 fs-13">{{ $e->first_name }} {{ $e->last_name }}</span>
                </span>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $e->project_code }} — {{ $e->project_name }}</div>
                <div class="fs-11 text-muted">
                  {{ $e->task_code ? $e->task_code . ' • ' . $e->task_title : ($e->notes ?? 'General work') }}
                  @if(!empty($e->category_name))
                    <span class="ms-1 badge-soft badge-soft-secondary">{{ $e->category_name }}</span>
                  @endif
                </div>
              </td>
              <td>
                @php
                  $catNormal = isset($e->cat_normal_mins) ? (int) $e->cat_normal_mins : 0;
                  $catDelay = isset($e->cat_delay_mins) ? (int) $e->cat_delay_mins : 0;
                  $tier = 'normal';
                  $tierLabel = '';
                  if (!$e->is_running && $catNormal > 0) {
                    if ($catDelay > 0 && $e->duration_minutes > $catDelay) {
                      $tier = 'critical';
                      $tierLabel = 'Delay Work';
                    } elseif ($e->duration_minutes > $catNormal) {
                      $tier = 'delay';
                      $tierLabel = 'Delay';
                    }
                  }
                  $durText = $h . 'h ' . str_pad($m, 2, '0', STR_PAD_LEFT) . 'm';
                @endphp
                @if($e->is_running)
                  <span class="tt-status-badge badge rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 tabular-nums fs-11 fw-600"
                        data-started="{{ $e->started_at ? \Carbon\Carbon::parse($e->started_at, 'UTC')->toIso8601String() : '' }}"
                        data-normal="{{ $catNormal }}"
                        data-delay="{{ $catDelay }}"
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
                    <span class="badge rounded-pill px-2 py-1 tabular-nums fs-11 fw-600" style="background:rgba(37,99,235,0.12);color:#2563EB;">{{ $durText }}</span>
                  @else
                    <span class="code-pill">{{ $durText }}</span>
                  @endif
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
          @empty
            <tr>
              <td colspan="7" class="text-center py-5">
                <i class="bi bi-stopwatch fs-2 text-muted d-block mb-2"></i>
                <div class="fw-600 mb-1">No time entries yet</div>
                <div class="fs-12 text-muted">Start the live timer above or log a manual entry.</div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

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
              <input type="date" name="work_date" value="{{ now()->toDateString() }}" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Hours Spent</label>
              <input type="number" step="0.25" min="0.25" max="24" name="hours" class="form-control" placeholder="e.g. 2.5" required>
            </div>
            <div class="col-12">
              <label class="form-label required">Entry Reason / Notes</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="Describe work completed..." required></textarea>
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

    const badges = document.querySelectorAll('.tt-status-badge');
    if (!badges.length) return;

    const applyTier = (badge, elapsedMins) => {
      const normal = parseInt(badge.dataset.normal || '0', 10);
      const delay = parseInt(badge.dataset.delay || '0', 10);
      const labelEl = badge.querySelector('.tt-live-label');
      if (normal > 0 && delay > 0 && elapsedMins > delay) {
        badge.style.background = '#DC2626';
        badge.style.color = '#FFFFFF';
        if (labelEl) labelEl.textContent = '• Delay Work';
      } else if (normal > 0 && elapsedMins > normal) {
        badge.style.background = 'rgba(239,68,68,0.14)';
        badge.style.color = '#DC2626';
        if (labelEl) labelEl.textContent = '• Delay';
      } else {
        badge.style.background = 'rgba(37,99,235,0.12)';
        badge.style.color = '#2563EB';
        if (labelEl) labelEl.textContent = '';
      }
    };

    const tick = () => {
      const now = Date.now();
      badges.forEach(badge => {
        if (!badge.dataset.started) return;
        const startMs = Date.parse(badge.dataset.started);
        if (isNaN(startMs)) return;
        const elapsedSec = (now - startMs) / 1000;
        const txt = badge.querySelector('.tt-live-text');
        if (txt) txt.textContent = formatSec(elapsedSec);
        applyTier(badge, elapsedSec / 60);
      });
    };
    tick();
    setInterval(tick, 1000);
  })();
</script>
@endpush
