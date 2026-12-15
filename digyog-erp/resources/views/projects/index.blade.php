@extends('layouts.app')
@section('title', 'Projects')
@section('subtitle', 'Manage internal & client IT delivery projects.')

@section('content')
  @if(auth()->user()->hasPermission('projects.manage'))
  <div class="card mb-4"><div class="card-header">Create New Project</div><div class="card-body">
    <form method="POST" action="{{ route('projects.store') }}" class="row g-3">@csrf
      <div class="col-md-2"><input name="code" class="form-control" placeholder="PRJ-107" required></div>
      <div class="col-md-3"><input name="name" class="form-control" placeholder="Project Name" required></div>
      <div class="col-md-2"><input name="client_name" class="form-control" placeholder="Client" required></div>
      <div class="col-md-2"><input type="date" name="start_date" class="form-control" value="{{ now()->toDateString() }}" required></div>
      <div class="col-md-1"><select name="priority" class="form-select"><option>High</option><option selected>Medium</option><option>Low</option></select></div>
      <input type="hidden" name="status" value="Planning">
      <div class="col-md-2"><button class="btn btn-primary w-100">Add Project</button></div>
    </form>
  </div></div>
  @endif

  <div class="card"><div class="card-header">All Projects</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Code</th><th>Project / Client</th><th>PM</th><th>Stack</th><th>Progress</th><th>Budget (₹)</th><th>Status</th></tr></thead>
    <tbody>
      @foreach($projects as $p)<tr>
        <td class="fw-600">{{ $p->code }}</td>
        <td><strong>{{ $p->name }}</strong><div class="fs-11 text-muted">{{ $p->client_name }}</div></td>
        <td>{{ $p->manager_name ?? '—' }}</td>
        <td class="fs-12">{{ $p->tech_stack }}</td>
        <td><div class="d-flex align-items-center gap-2"><div class="progress" style="height:6px;width:70px;"><div class="progress-bar bg-primary" style="width:{{ $p->progress_percent }}%"></div></div><span class="fs-12">{{ $p->progress_percent }}%</span></div></td>
        <td class="tabular-nums">₹{{ number_format($p->budget) }}</td>
        <td><span class="badge-soft badge-soft-{{ $p->status === 'Completed' ? 'success' : ($p->status === 'In Progress' ? 'primary' : 'secondary') }}">{{ $p->status }}</span></td>
      </tr>@endforeach
    </tbody>
  </table></div></div>
@endsection
