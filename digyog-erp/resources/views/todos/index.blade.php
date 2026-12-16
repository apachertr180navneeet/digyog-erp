@extends('layouts.app')
@section('title', 'My To-Do List')
@section('subtitle', 'Personal admin checklist — track daily priorities, reminders, and action items.')

@section('actions')
  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTodoModal">
    <i class="bi bi-plus-lg me-1"></i>Add To-Do
  </button>
@endsection

@section('content')
  <!-- KPI Strip -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Total To-Dos</div><div class="kpi-value tabular-nums" id="todoKpiTotal">{{ $stats['total'] }}</div></div>
          <div class="kpi-icon primary"><i class="bi bi-list-check"></i></div>
        </div>
        <div class="kpi-meta">All checklist items</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Pending</div><div class="kpi-value tabular-nums" id="todoKpiPending">{{ $stats['pending'] }}</div></div>
          <div class="kpi-icon warning"><i class="bi bi-hourglass-split"></i></div>
        </div>
        <div class="kpi-meta">Action required</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Completed</div><div class="kpi-value tabular-nums text-success" id="todoKpiCompleted">{{ $stats['completed'] }}</div></div>
          <div class="kpi-icon success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">Done &amp; closed</div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6">
      <div class="kpi-card">
        <div class="kpi-top">
          <div><div class="kpi-label">Overdue</div><div class="kpi-value tabular-nums {{ $stats['overdue'] > 0 ? 'text-danger' : '' }}" id="todoKpiOverdue">{{ $stats['overdue'] }}</div></div>
          <div class="kpi-icon danger"><i class="bi bi-exclamation-circle-fill"></i></div>
        </div>
        <div class="kpi-meta">Past due date</div>
      </div>
    </div>
  </div>

  <!-- To-Do Table -->
  <div class="card border-0 shadow-sm">
    <div class="table-toolbar">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="input-group input-group-sm" style="width:240px;">
          <span class="input-group-text bg-transparent"><i class="bi bi-search text-muted"></i></span>
          <input type="search" class="form-control" placeholder="Search to-do..." data-table-search="todoTbl">
        </div>
        <div class="d-inline-flex align-items-center gap-1 p-1 rounded-3 border" id="todoFilterPills" style="background:rgba(148,163,184,0.08);">
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 todo-pill active" data-todo-filter="all">All</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 todo-pill" data-todo-filter="pending">Pending</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 todo-pill" data-todo-filter="completed">Completed</button>
          <button type="button" class="btn btn-sm border-0 rounded-2 px-2 py-1 fs-12 fw-600 todo-pill" data-todo-filter="high">High / Urgent</button>
        </div>
      </div>
      <span class="badge-soft badge-soft-primary"><span data-table-count="todoTbl">{{ $todos->count() }}</span> Item(s)</span>
    </div>
    <style>
      #todoFilterPills .todo-pill { color: var(--dyg-text-muted, #64748B); background: transparent; transition: all 0.15s ease; }
      #todoFilterPills .todo-pill.active { background: var(--dyg-surface, #FFFFFF); color: var(--dyg-text, #0F172A); box-shadow: 0 1px 3px rgba(15,23,42,0.1); }
      .todo-done-text { text-decoration: line-through; opacity: 0.55; }
    </style>

    <div class="table-responsive">
      <table class="table table-erp mb-0" id="todoTbl">
        <thead>
          <tr>
            <th style="width:52px;" class="text-center">Done</th>
            <th>To-Do Item</th>
            <th style="width:120px;">Priority</th>
            <th style="width:130px;">Due Date</th>
            <th style="width:120px;">Status</th>
            <th class="text-end" style="width:105px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($todos as $td)
            @php
              $prTone = match($td->priority) {
                'Urgent' => 'danger',
                'High' => 'warning',
                'Medium' => 'info',
                default => 'secondary',
              };
              $isOverdue = !$td->is_completed && $td->due_date && $td->due_date < $today;
            @endphp
            <tr class="todo-row"
                data-done="{{ $td->is_completed ? '1' : '0' }}"
                data-priority="{{ $td->priority }}"
                data-overdue="{{ $isOverdue ? '1' : '0' }}">
              <td class="text-center">
                <input type="checkbox"
                       class="form-check-input todo-toggle-cb"
                       style="width:18px;height:18px;cursor:pointer;"
                       data-toggle-url="{{ route('todos.toggle', $td->id) }}"
                       @checked($td->is_completed)>
              </td>
              <td>
                <div class="fw-600 fs-13 todo-title-el {{ $td->is_completed ? 'todo-done-text' : '' }}">{{ $td->title }}</div>
                @if($td->notes)
                  <div class="fs-11 text-muted">{{ $td->notes }}</div>
                @endif
              </td>
              <td><span class="badge-soft badge-soft-{{ $prTone }}">{{ $td->priority }}</span></td>
              <td class="fs-13 tabular-nums">
                @if($td->due_date)
                  <span class="{{ $isOverdue ? 'text-danger fw-600' : '' }}">
                    {{ \Carbon\Carbon::parse($td->due_date)->format('d-m-Y') }}
                  </span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <span class="badge-soft todo-status-badge badge-soft-{{ $td->is_completed ? 'success' : ($isOverdue ? 'danger' : 'warning') }}">
                  {{ $td->is_completed ? 'Completed' : ($isOverdue ? 'Overdue' : 'Pending') }}
                </span>
              </td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="tbl-action-btn edit" data-bs-toggle="modal" data-bs-target="#editTodoModal{{ $td->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                  <form method="POST" action="{{ route('todos.destroy', $td->id) }}" data-confirm="Delete to-do '{{ $td->title }}'?" class="mb-0">
                    @csrf @method('DELETE')
                    <button type="submit" class="tbl-action-btn delete" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>

            <!-- Edit Modal -->
            <div class="modal fade" id="editTodoModal{{ $td->id }}" tabindex="-1" aria-hidden="true">
              <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                  <form method="POST" action="{{ route('todos.update', $td->id) }}">
                    @csrf @method('PUT')
                    <div class="modal-header">
                      <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i>Edit To-Do</h6>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                      <div class="col-12">
                        <label class="form-label required">Title</label>
                        <input type="text" name="title" class="form-control" value="{{ $td->title }}" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label required">Priority</label>
                        <select name="priority" class="form-select" required>
                          @foreach(['Low', 'Medium', 'High', 'Urgent'] as $pr)
                            <option value="{{ $pr }}" @selected($td->priority === $pr)>{{ $pr }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="{{ $td->due_date }}">
                      </div>
                      <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ $td->notes }}</textarea>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                      <button type="submit" class="btn btn-sm btn-primary">Update To-Do</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          @empty
            <tr>
              <td colspan="6" class="text-center py-5">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width:60px;height:60px;background:var(--dyg-primary-soft);color:var(--dyg-primary);">
                  <i class="bi bi-check2-circle fs-3"></i>
                </div>
                <h6 class="fw-bold mb-1">Your to-do list is empty</h6>
                <p class="text-muted fs-13 mb-3">Add your first task or reminder to stay organized.</p>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addTodoModal">
                  <i class="bi bi-plus-lg me-1"></i>Add First To-Do
                </button>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- Add To-Do Modal -->
  <div class="modal fade" id="addTodoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="{{ route('todos.store') }}">
          @csrf
          <div class="modal-header">
            <h6 class="modal-title fw-bold"><i class="bi bi-check2-circle text-primary"></i>Add New To-Do</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body row g-3">
            <div class="col-12">
              <label class="form-label required">Title</label>
              <input type="text" name="title" class="form-control" placeholder="e.g. Review monthly payroll & approve pending leaves" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">Priority</label>
              <select name="priority" class="form-select" required>
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
                <option value="Urgent">Urgent</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Due Date</label>
              <input type="date" name="due_date" class="form-control" value="{{ date('Y-m-d') }}">
            </div>
            <div class="col-12">
              <label class="form-label">Notes (Optional)</label>
              <textarea name="notes" class="form-control" rows="2" placeholder="Additional details or checklist notes..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary">Save To-Do</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    const rows = Array.from(document.querySelectorAll('#todoTbl tbody tr.todo-row'));
    const filterBtns = document.querySelectorAll('#todoFilterPills .todo-pill');
    const countEl = document.querySelector('[data-table-count="todoTbl"]');

    function refreshTodoKpis() {
      const liveRows = Array.from(document.querySelectorAll('#todoTbl tbody tr.todo-row'));
      let total = liveRows.length;
      let completed = 0;
      let pending = 0;
      let overdue = 0;
      liveRows.forEach(r => {
        if (r.dataset.done === '1') completed++;
        else {
          pending++;
          if (r.dataset.overdue === '1') overdue++;
        }
      });
      const elT = document.getElementById('todoKpiTotal');
      const elP = document.getElementById('todoKpiPending');
      const elC = document.getElementById('todoKpiCompleted');
      const elO = document.getElementById('todoKpiOverdue');
      if (elT) elT.textContent = total;
      if (elP) elP.textContent = pending;
      if (elC) elC.textContent = completed;
      if (elO) elO.textContent = overdue;
    }

    filterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        filterBtns.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const mode = btn.dataset.todoFilter;
        let visible = 0;
        Array.from(document.querySelectorAll('#todoTbl tbody tr.todo-row')).forEach(row => {
          const match =
            mode === 'all' ||
            (mode === 'pending' && row.dataset.done === '0') ||
            (mode === 'completed' && row.dataset.done === '1') ||
            (mode === 'high' && (row.dataset.priority === 'High' || row.dataset.priority === 'Urgent'));
          row.style.display = match ? '' : 'none';
          if (match) visible++;
        });
        if (countEl) countEl.textContent = visible;
      });
    });

    // AJAX Check / Uncheck
    document.addEventListener('change', function (e) {
      if (!e.target.matches('.todo-toggle-cb')) return;
      const cb = e.target;
      const url = cb.dataset.toggleUrl;
      const row = cb.closest('tr.todo-row');
      if (!url) return;

      cb.disabled = true;
      fetch(url, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
      })
        .then(res => res.json())
        .then(data => {
          if (data && data.ok) {
            const done = !!data.is_completed;
            if (row) {
              row.dataset.done = done ? '1' : '0';
              const titleEl = row.querySelector('.todo-title-el');
              if (titleEl) titleEl.classList.toggle('todo-done-text', done);
              const badge = row.querySelector('.todo-status-badge');
              if (badge) {
                badge.className = 'badge-soft todo-status-badge badge-soft-' + (done ? 'success' : (row.dataset.overdue === '1' ? 'danger' : 'warning'));
                badge.textContent = done ? 'Completed' : (row.dataset.overdue === '1' ? 'Overdue' : 'Pending');
              }
            }
            refreshTodoKpis();
            window.swalToast?.('success', data.message || 'Updated!');
          } else {
            cb.checked = !cb.checked;
            window.swalToast?.('error', data?.message || 'Failed to update.');
          }
        })
        .catch(() => {
          cb.checked = !cb.checked;
          window.swalToast?.('error', 'Network error.');
        })
        .finally(() => {
          cb.disabled = false;
        });
    });
  })();
</script>
@endpush
