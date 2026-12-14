@extends('layouts.app')
@section('title', 'Task Kanban Board')
@section('subtitle', 'Drag and drop cards — updates are saved live in MySQL (digiyogerp).')
@section('actions')<a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-secondary">List View</a>@endsection

@section('content')
  <div class="kanban-board" id="liveKanban">
    @foreach($columns as $col)
      @php $colTasks = $tasks->get($col, collect()); @endphp
      <div class="kanban-col" data-status="{{ $col }}">
        <div class="kanban-col-header"><span>{{ $col }}</span><span class="badge-soft badge-soft-primary kanban-count">{{ $colTasks->count() }}</span></div>
        <div class="kanban-cards">
          @foreach($colTasks as $t)
          <div class="kanban-card {{ $t->status==='Completed'?'status-completed':($t->status==='Overdue'?'status-overdue':'status-in-progress') }}" draggable="true" data-task-id="{{ $t->id }}">
            <div class="d-flex justify-content-between mb-1"><span class="fs-11 fw-600 text-muted">{{ $t->code }}</span><span class="badge-soft badge-soft-{{ $t->priority==='Critical'?'danger':'primary' }}">{{ $t->priority }}</span></div>
            <div class="fw-600 fs-13 mb-2">{{ $t->title }}</div>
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
  document.querySelectorAll('.kanban-cards').forEach(col => {
    col.addEventListener('drop', () => {
      const card = col.querySelector('.kanban-card.dragging') || document.querySelector('.kanban-card:last-child');
      const taskId = card?.dataset.taskId;
      const newStatus = col.closest('.kanban-col')?.dataset.status;
      if (!taskId || !newStatus) return;
      fetch(`/tasks/${taskId}/status`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify({ status: newStatus })
      }).then(() => window.showToast?.(`Saved to MySQL: ${newStatus}`, 'success'));
    });
  });
</script>
@endpush
