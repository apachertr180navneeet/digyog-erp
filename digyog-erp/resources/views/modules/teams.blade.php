@extends('layouts.app')
@section('title', 'Teams')
@section('subtitle', 'Cross-functional IT squads (employees can belong to multiple teams & projects).')
@section('content')
  <div class="card"><div class="card-header">Digyog Teams</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Code</th><th>Team Name</th><th>Department</th><th>Team Leader</th><th>Status</th></tr></thead>
    <tbody>@foreach($teams as $t)<tr><td class="fw-600">{{ $t->code }}</td><td class="fw-600">{{ $t->name }}</td><td>{{ $t->dept_name }}</td><td>{{ $t->lead_name }}</td><td><span class="badge-soft badge-soft-success">Active</span></td></tr>@endforeach</tbody>
  </table></div></div>
@endsection
