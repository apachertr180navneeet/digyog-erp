@extends('layouts.app')
@section('title', 'Time Tracking')
@section('subtitle', 'Active work timer (single active timer rule) & manual time entries.')
@section('content')
  <div class="card mb-4"><div class="card-body text-center py-4">
    <span id="timerStateBadge" class="badge-soft badge-soft-secondary mb-2">Ready (Single Active Timer)</span>
    <div class="live-clock my-2" id="activeTimerDisplay">00:00:00</div>
    <div class="d-flex justify-content-center gap-2 mt-3">
      <button class="btn btn-success" id="timerStartBtn">Start</button>
      <button class="btn btn-warning" id="timerPauseBtn">Pause</button>
      <button class="btn btn-danger" id="timerStopBtn">Stop</button>
    </div>
  </div></div>
  <div class="card mb-4"><div class="card-header">Manual Time Entry</div><div class="card-body">
    <form method="POST" action="{{ route('time-tracking.store') }}" class="row g-2">@csrf
      <div class="col-md-3"><select name="project_id" class="form-select">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach</select></div>
      <div class="col-md-2"><input type="date" name="work_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
      <div class="col-md-2"><input type="number" step="0.25" name="hours" class="form-control" placeholder="Hours" required></div>
      <div class="col-md-3"><input type="text" name="notes" class="form-control" placeholder="Reason / note" required></div>
      <div class="col-md-2"><button class="btn btn-primary w-100">Log Time</button></div>
    </form>
  </div></div>
  <div class="card"><div class="card-header">Time Entries</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Date</th><th>Employee</th><th>Project</th><th>Task</th><th>Minutes</th><th>Source</th><th>Status</th></tr></thead>
    <tbody>@forelse($entries as $e)<tr><td>{{ \Carbon\Carbon::parse($e->work_date)->format('d-m-Y') }}</td><td>{{ $e->first_name }} {{ $e->last_name }}</td><td>{{ $e->project_code }}</td><td>{{ $e->task_code ?? '—' }}</td><td>{{ $e->duration_minutes }}m</td><td>{{ $e->source }}</td><td><span class="badge-soft badge-soft-warning">{{ $e->approval_status }}</span></td></tr>@empty<tr><td colspan="7" class="text-center text-muted py-3">No time entries yet.</td></tr>@endforelse</tbody>
  </table></div></div>
@endsection
