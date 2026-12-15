@extends('layouts.app')
@section('title', 'Daily Work Reports')
@section('subtitle', 'End-of-day updates linked to Employee → Project → Task.')

@section('actions')
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal">
    <i class="bi bi-plus-lg me-1"></i>Submit Report
  </button>
@endsection

@section('content')
  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Total Reports</div><div class="kpi-value">{{ $stats['total'] }}</div></div><div class="kpi-icon primary"><i class="bi bi-journal-text"></i></div></div></div></div>
    <div class="col-xl-3 col-sm-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Submitted Today</div><div class="kpi-value">{{ $stats['today'] }}</div></div><div class="kpi-icon info"><i class="bi bi-calendar-check-fill"></i></div></div></div></div>
    <div class="col-xl-3 col-sm-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Pending Review</div><div class="kpi-value">{{ $stats['pending'] }}</div></div><div class="kpi-icon warning"><i class="bi bi-hourglass-split"></i></div></div></div></div>
    <div class="col-xl-3 col-sm-6"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">Approved</div><div class="kpi-value">{{ $stats['approved'] }}</div></div><div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div></div></div></div>
  </div>

  <!-- Reports DataGrid -->
  <div class="card">
    <div class="table-toolbar">
      <form method="GET" action="{{ route('daily-reports.index') }}" class="d-flex flex-wrap align-items-center gap-2 w-100">
        <div class="input-group input-group-sm" style="max-width:250px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search employee, task..." data-table-search="drTbl">
        </div>
        <select name="project_id" class="form-select form-select-sm" style="width:auto;min-width:155px;">
          <option value="">All Projects</option>
          @foreach($projects as $p)
            <option value="{{ $p->id }}" @selected(request('project_id') == $p->id)>{{ $p->code }} — {{ $p->name }}</option>
          @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width:auto;">
          <option value="">All Status</option>
          @foreach(['Submitted', 'Approved', 'Rejected'] as $st)
            <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request('project_id') || request('status'))
          <a href="{{ route('daily-reports.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
        <span class="ms-lg-auto badge-soft badge-soft-primary">{{ $reports->count() }} Report(s)</span>
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-erp" id="drTbl">
        <thead>
          <tr>
            <th style="width:46px;" class="text-center">#</th>
            <th>Date</th>
            <th>Employee</th>
            <th>Project &amp; Task</th>
            <th>Work Completed</th>
            <th>Hours</th>
            <th>Status</th>
            <th class="text-end" style="width:130px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($reports as $idx => $r)
            @php
              $tone = $r->status === 'Approved' ? 'success' : ($r->status === 'Rejected' ? 'danger' : 'warning');
            @endphp
            <tr>
              <td class="text-center text-muted fw-600 tabular-nums">{{ $idx + 1 }}</td>
              <td class="fs-13 tabular-nums">{{ \Carbon\Carbon::parse($r->report_date)->format('d-m-Y') }}</td>
              <td>
                <span class="d-inline-flex align-items-center gap-2">
                  <span class="avatar avatar-sm" style="background:{{ $r->avatar_color ?? '#2563EB' }};width:26px;height:26px;font-size:10px;">{{ strtoupper(substr($r->first_name,0,1).substr($r->last_name,0,1)) }}</span>
                  <div>
                    <div class="fw-600 fs-13" style="line-height:1.2;">{{ $r->first_name }} {{ $r->last_name }}</div>
                    <div class="fs-11 text-muted">{{ $r->employee_code }}</div>
                  </div>
                </span>
              </td>
              <td>
                <div class="fw-600 fs-13">{{ $r->project_code ? $r->project_code . ' — ' . $r->project_name : '—' }}</div>
                @if($r->task_code)
                  <span class="badge-soft badge-soft-info mt-1">{{ $r->task_code }}: {{ \Illuminate\Support\Str::limit($r->task_title, 24) }}</span>
                @endif
              </td>
              <td class="fs-13" style="max-width:280px;">{{ \Illuminate\Support\Str::limit($r->work_completed, 90) }}</td>
              <td><span class="code-pill">{{ $r->hours_spent }}h</span></td>
              <td><span class="badge-soft badge-soft-{{ $tone }}">{{ $r->status }}</span></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  @if(auth()->user()->hasPermission('tasks.manage') && $r->status === 'Submitted')
                    <form method="POST" action="{{ route('daily-reports.approve', $r->id) }}">@csrf<button type="submit" class="tbl-action-btn view" title="Approve"><i class="bi bi-check-lg"></i></button></form>
                    <form method="POST" action="{{ route('daily-reports.reject', $r->id) }}">@csrf<button type="submit" class="tbl-action-btn delete" title="Reject"><i class="bi bi-x-lg"></i></button></form>
                  @endif
                  <form method="POST" action="{{ route('daily-reports.destroy', $r->id) }}" onsubmit="return confirm('Delete this daily report?')">@csrf @method('DELETE')<button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button></form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-5">
                <i class="bi bi-journal-text fs-2 text-muted d-block mb-2"></i>
                <div class="fw-600 mb-1">No daily reports submitted yet</div>
                <div class="fs-12 text-muted mb-3">Click Submit Report to log daily progress linked to an employee, project, and task.</div>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addReportModal"><i class="bi bi-plus-lg me-1"></i>Submit First Report</button>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Submit Report Modal (Cascading Employee -> Project -> Task) -->
  <div class="modal fade" id="addReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
        <form method="POST" action="{{ route('daily-reports.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-journal-plus text-primary"></i>Submit Daily Work Report</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-md-4">
              <label class="form-label required" for="drEmployee">Employee</label>
              <select id="drEmployee" name="employee_id" class="form-select" required @disabled($isEmployee)>
                @if(!$isEmployee)<option value="">Select employee...</option>@endif
                @foreach($employees as $e)
                  <option value="{{ $e->id }}" @selected(($emp?->id) == $e->id)>{{ $e->first_name }} {{ $e->last_name }} ({{ $e->employee_code }})</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="drProject">Project</label>
              <select id="drProject" name="project_id" class="form-select">
                <option value="">Select project...</option>
                @foreach($projects as $p)
                  <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="drTask">Task</label>
              <select id="drTask" name="task_id" class="form-select">
                <option value="">Select task...</option>
                @foreach($tasks as $t)
                  <option value="{{ $t->id }}" data-project-id="{{ $t->project_id }}" data-assignee-id="{{ $t->assignee_id ?? '' }}">{{ $t->code }} — {{ $t->title }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="drDate">Report Date</label>
              <input type="date" id="drDate" name="report_date" value="{{ now()->toDateString() }}" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required" for="drHours">Hours Spent</label>
              <input type="number" step="0.5" min="0.5" max="24" id="drHours" name="hours_spent" value="8" class="form-control tabular-nums" required>
            </div>
            <div class="col-12">
              <label class="form-label required" for="drCompleted">Work Completed</label>
              <textarea id="drCompleted" name="work_completed" class="form-control" rows="2" placeholder="What did you finish today?" required></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="drBlockers">Blockers / Issues</label>
              <textarea id="drBlockers" name="blockers" class="form-control" rows="2" placeholder="Any blockers or dependencies?"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="drNext">Next Day Plan</label>
              <textarea id="drNext" name="next_day_plan" class="form-control" rows="2" placeholder="Plan for tomorrow..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check2-circle me-1"></i>Submit Report</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const empProjectsMap = @json($empProjectsMap);
    const empSel = document.getElementById('drEmployee');
    const projSel = document.getElementById('drProject');
    const taskSel = document.getElementById('drTask');
    if (!empSel || !projSel || !taskSel) return;

    const allProjOpts = Array.from(projSel.options).slice(1).map(o => ({ value: o.value, text: o.text }));
    const allTaskOpts = Array.from(taskSel.options).slice(1).map(o => ({
      value: o.value, text: o.text, projectId: o.dataset.projectId, assigneeId: o.dataset.assigneeId
    }));

    function filterProjects() {
      const empId = empSel.value;
      const allowed = empId && empProjectsMap[empId]?.length ? empProjectsMap[empId].map(String) : null;
      projSel.innerHTML = '<option value="">Select project...</option>';
      allProjOpts.forEach(p => {
        if (!allowed || allowed.includes(p.value)) {
          projSel.add(new Option(p.text, p.value));
        }
      });
      filterTasks();
    }

    function filterTasks() {
      const empId = empSel.value;
      const projId = projSel.value;
      taskSel.innerHTML = '<option value="">Select task...</option>';
      allTaskOpts.forEach(t => {
        const matchProj = !projId || t.projectId === projId;
        const matchEmp = !empId || !t.assigneeId || t.assigneeId === empId;
        if (matchProj && matchEmp) {
          taskSel.add(new Option(t.text, t.value));
        }
      });
    }

    empSel.addEventListener('change', filterProjects);
    projSel.addEventListener('change', filterTasks);
    filterProjects();
  })();
</script>
@endpush
