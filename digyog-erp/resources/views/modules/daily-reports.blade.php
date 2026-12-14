@extends('layouts.app')
@section('title', 'Daily Work Reports')
@section('subtitle', 'End-of-day updates feeding 10% of the configurable efficiency score.')
@section('content')
  <div class="card mb-4"><div class="card-header">Submit Daily Report</div><div class="card-body">
    <form method="POST" action="{{ route('daily-reports.store') }}" class="row g-3">@csrf
      <div class="col-md-4"><label class="form-label">Project</label><select name="project_id" class="form-select">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="report_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Hours Spent</label><input type="number" step="0.5" name="hours_spent" value="8" class="form-control" required></div>
      <div class="col-12"><label class="form-label required">Work Completed</label><textarea name="work_completed" class="form-control" rows="2" required></textarea></div>
      <div class="col-md-6"><label class="form-label">Blockers</label><textarea name="blockers" class="form-control" rows="2"></textarea></div>
      <div class="col-md-6"><label class="form-label">Next Day Plan</label><textarea name="next_day_plan" class="form-control" rows="2"></textarea></div>
      <div class="col-12 text-end"><button class="btn btn-primary">Submit Report</button></div>
    </form>
  </div></div>
  <div class="card"><div class="card-header">Submitted Reports</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Date</th><th>Employee</th><th>Project</th><th>Hours</th><th>Completed</th><th>Status</th></tr></thead>
    <tbody>@forelse($reports as $r)<tr><td>{{ \Carbon\Carbon::parse($r->report_date)->format('d-m-Y') }}</td><td>{{ $r->first_name }} {{ $r->last_name }}</td><td>{{ $r->project_code ?? '—' }}</td><td>{{ $r->hours_spent }}h</td><td>{{ \Illuminate\Support\Str::limit($r->work_completed, 60) }}</td><td><span class="badge-soft badge-soft-primary">{{ $r->status }}</span></td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-3">No reports submitted yet.</td></tr>@endforelse</tbody>
  </table></div></div>
@endsection
