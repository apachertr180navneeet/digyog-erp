@extends('layouts.app')
@section('title', 'Task Kanban Board')
@section('subtitle', 'Drag and drop cards — moving to In Progress auto-starts the live timer.')
@section('actions')<a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">List View</a>@endsection

@section('content')
  <div class="kanban-board" id="liveKanban">
    @foreach($columns as $col)
      @php $colTasks = $tasks->get($col, collect()); @endphp
      <div class="kanban-col" data-status="{{ $col }}">
        <div class="kanban-col-header"><span>{{ $col }}</span><span class="badge-soft badge-soft-primary kanban-count">{{ $colTasks->count() }}</span></div>
        <div class="kanban-cards">
          @foreach($colTasks as $t)
          @php $startedAtIso = $runningTimers->get($t->id); @endphp
          <div class="kanban-card {{ $t->status==='Completed'?'status-completed':($t->status==='Overdue'?'status-overdue':'status-in-progress') }}" draggable="true" data-task-id="{{ $t->id }}">
            <div class="d-flex justify-content-between mb-1"><span class="fs-11 fw-600 text-muted">{{ $t->code }}</span><span class="badge-soft badge-soft-{{ $t->priority==='Critical'?'danger':'primary' }}">{{ $t->priority }}</span></div>
            <div class="fw-600 fs-13 mb-2">{{ $t->title }}</div>
            <div class="task-live-timer mb-2 {{ $startedAtIso ? '' : 'd-none' }}" data-started-at="{{ $startedAtIso ?? '' }}">
              <span class="badge-soft badge-soft-success d-inline-flex align-items-center gap-1 tabular-nums fs-11">
                <i class="bi bi-record-fill text-success" style="font-size:8px;"></i>
                <span class="timer-text">00:00:00</span>
              </span>
            </div>
            <div class="d-flex justify-content-between fs-11 text-muted"><span>{{ $t->project_code }}</span><span>{{ $t->assignee_name ?? 'Unassigned' }}</span></div>
          </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>
@endsection

@push('scripts')
<script>
  (function () {
    function formatElapsed(sec) {
      sec = Math.max(0, Math.floor(sec));
      const h = String(Math.floor(sec / 3600)).padStart(2, '0');
      const m = String(Math.floor((sec % 3600) / 60)).padStart(2, '0');
      const s = String(sec % 60).padStart(2, '0');
      return `${h}:${m}:${s}`;
    }

    function tickTimers() {
      const now = Date.now();
      document.querySelectorAll('.task-live-timer').forEach(el => {
        const iso = el.dataset.startedAt;
        if (!iso || el.classList.contains('d-none')) return;
        const startMs = Date.parse(iso);
        if (isNaN(startMs)) return;
        const txt = el.querySelector('.timer-text');
        if (txt) txt.textContent = formatElapsed((now - startMs) / 1000);
      });
    }

    tickTimers();
    setInterval(tickTimers, 1000);

    let activeDraggedCard = null;
    document.querySelectorAll('#liveKanban .kanban-card').forEach(card => {
      card.addEventListener('dragstart', () => {
        activeDraggedCard = card;
      });
    });

    document.querySelectorAll('#liveKanban .kanban-cards').forEach(col => {
      col.addEventListener('drop', () => {
        const card = activeDraggedCard;
        activeDraggedCard = null;
        const taskId = card?.dataset.taskId;
        const newStatus = col.closest('.kanban-col')?.dataset.status;
        if (!taskId || !newStatus) return;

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
            if (!data || !data.ok) return;
            const timerEl = card.querySelector('.task-live-timer');
            if (timerEl) {
              if (data.timer_running && data.timer_started_at) {
                timerEl.dataset.startedAt = data.timer_started_at;
                timerEl.classList.remove('d-none');
                tickTimers();
              } else {
                timerEl.dataset.startedAt = '';
                timerEl.classList.add('d-none');
              }
            }
            window.showToast?.(data.message || `Saved: ${newStatus}`, 'success');
          })
          .catch(() => {
            window.showToast?.('Failed to update task status.', 'error');
          });
      });
    });
  })();
</script>
@endpush
