@extends('layouts.app')
@section('title', 'Tasks & Subtasks')
@section('subtitle', 'Track tasks, automatic deadline status & carry-forward (original Task ID never duplicated).')
@section('actions')<a href="{{ route('tasks.kanban') }}" class="btn btn-sm btn-primary"><i class="bi bi-columns-gap me-1"></i>Open Kanban Board</a>@endsection

@section('content')
  @if(auth()->user()->hasPermission('tasks.manage'))
  <div class="card mb-4"><div class="card-header">Create Task</div><div class="card-body">
    <form method="POST" action="{{ route('tasks.store') }}" class="row g-2">@csrf
      <div class="col-md-2"><input name="code" class="form-control" placeholder="TSK-209" required></div>
      <div class="col-md-3"><input name="title" class="form-control" placeholder="Task title" required></div>
      <div class="col-md-2"><select name="project_id" class="form-select">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }}</option>@endforeach</select></div>
      <div class="col-md-2"><select name="assignee_id" class="form-select">@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->first_name }} {{ $e->last_name }}</option>@endforeach</select></div>
      <div class="col-md-1"><select name="priority" class="form-select"><option>High</option><option selected>Medium</option><option>Low</option><option>Critical</option></select></div>
      <input type="hidden" name="status" value="To Do">
      <div class="col-md-2"><button class="btn btn-primary w-100">Add Task</button></div>
    </form>
  </div></div>
  @endif

  <div class="card"><div class="card-header">All Tasks</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Code</th><th>Task</th><th>Project</th><th>Assignee</th><th>Priority</th><th>Due Date</th><th>CF</th><th>Status</th><th>Carry-Forward</th></tr></thead>
    <tbody>
      @foreach($tasks as $t)
      @php $tone = match($t->status){'Completed'=>'success','Overdue'=>'danger','In Progress'=>'primary','In Review'=>'warning','Testing'=>'info',default=>'secondary'}; @endphp
      <tr>
        <td class="fw-600">{{ $t->code }}</td>
        <td>{{ $t->title }}</td>
        <td>{{ $t->project_code }}</td>
        <td>{{ $t->assignee_name ?? '—' }}</td>
        <td><span class="badge-soft badge-soft-{{ $t->priority==='Critical'?'danger':($t->priority==='High'?'warning':'secondary') }}">{{ $t->priority }}</span></td>
        <td>{{ $t->due_date ? \Carbon\Carbon::parse($t->due_date)->format('d-m-Y') : '—' }}</td>
        <td><span class="badge-soft badge-soft-{{ $t->carry_forward_count>0?'warning':'secondary' }}">{{ $t->carry_forward_count }}x</span></td>
        <td><span class="badge-soft badge-soft-{{ $tone }}">{{ $t->status }}</span></td>
        <td>
          @if($t->status !== 'Completed' && auth()->user()->hasPermission('tasks.manage'))
          <form method="POST" action="{{ route('tasks.carry-forward', $t->id) }}" class="d-flex gap-1">@csrf
            <input type="date" name="revised_due_date" class="form-control form-control-sm" value="{{ now()->addDay()->toDateString() }}" style="width:130px;" required>
            <button class="btn btn-sm btn-outline-warning" title="Preserve Task ID & increment carry-forward count">CF</button>
          </form>
          @endif
        </td>
      </tr>@endforeach
    </tbody>
  </table></div></div>
@endsection
