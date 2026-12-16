@extends('layouts.app')
@section('title', 'Company Settings')
@section('subtitle', 'System defaults, departments, holidays & audit logs in digiyogerp.')
@section('content')
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">System Settings</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Key</th><th>Value</th></tr></thead><tbody>@foreach($settings as $s)<tr><td class="fw-600">{{ $s->key }}</td><td>{{ $s->value }}</td></tr>@endforeach</tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Departments</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Code</th><th>Name</th></tr></thead><tbody>@foreach($departments as $d)<tr><td>{{ $d->code }}</td><td class="fw-600">{{ $d->name }}</td></tr>@endforeach</tbody></table></div></div></div>
    <div class="col-12"><div class="card"><div class="card-header">Recent Audit Logs</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Time (IST)</th><th>User</th><th>Module</th><th>Action</th><th>IP</th></tr></thead><tbody>@forelse($auditLogs as $l)<tr><td>{{ \Carbon\Carbon::parse($l->created_at)->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td><td>{{ $l->email ?? 'System' }}</td><td>{{ $l->module }}</td><td>{{ $l->action }}</td><td>{{ $l->ip_address }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-3">No audit events recorded yet.</td></tr>@endforelse</tbody></table></div></div></div>
  </div>
@endsection
