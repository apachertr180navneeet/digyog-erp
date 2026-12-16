@extends('layouts.app')
@section('title', $employee->first_name . ' ' . $employee->last_name)
@section('subtitle', $employee->employee_code . ' • ' . ($employee->department_name ?? 'Digyog'))
@section('actions')<a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Back to Listing</a>@endsection

@section('content')
  <div class="card mb-4"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    @if(!empty($employee->image_path))
      <img src="{{ asset($employee->image_path) }}" alt="{{ $employee->first_name }}" class="rounded-circle border" style="width:68px;height:68px;object-fit:cover;">
    @else
      <div class="avatar avatar-xl" style="background:{{ $employee->avatar_color }};">{{ strtoupper(substr($employee->first_name,0,1).substr($employee->last_name,0,1)) }}</div>
    @endif
    <div>
      <h4 class="fw-bold mb-1">{{ $employee->first_name }} {{ $employee->last_name }} <span class="fs-13 text-muted fw-normal">({{ $employee->employee_code }})</span></h4>
      <div class="fs-13 text-muted">{{ $employee->email }} • {{ $employee->phone }} • Joined {{ \Carbon\Carbon::parse($employee->joining_date)->format('d-m-Y') }}</div>
      <div class="mt-2 d-flex flex-wrap gap-2"><span class="badge-soft badge-soft-success">{{ $employee->status }}</span><span class="badge-soft badge-soft-primary">Monthly Ref: ₹{{ number_format($employee->monthly_salary) }}</span></div>
    </div>
  </div></div>

  <div class="row g-3">
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Leave Balances (2026)</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Type</th><th>Used</th><th>Available</th></tr></thead><tbody>@foreach($balances as $b)<tr><td>{{ $b->type_name }}</td><td>{{ $b->used }}</td><td class="fw-600 text-success">{{ $b->available }}</td></tr>@endforeach</tbody></table></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Assigned Tasks</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Code</th><th>Task</th><th>Status</th></tr></thead><tbody>@forelse($tasks as $t)<tr><td>{{ $t->code }}</td><td>{{ $t->title }}</td><td><span class="badge-soft badge-soft-primary">{{ $t->status }}</span></td></tr>@empty<tr><td colspan="3" class="text-muted text-center">No tasks assigned.</td></tr>@endforelse</tbody></table></div></div></div>
    <div class="col-lg-4"><div class="card h-100"><div class="card-header">Recent Attendance</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Net Mins</th><th>Status</th></tr></thead><tbody>@forelse($attendance as $a)<tr><td>{{ \Carbon\Carbon::parse($a->attendance_date)->format('d-m-Y') }}</td><td>{{ $a->net_minutes }}m</td><td><span class="badge-soft badge-soft-success">{{ $a->status }}</span></td></tr>@empty<tr><td colspan="3" class="text-muted text-center">No logs yet.</td></tr>@endforelse</tbody></table></div></div></div>
  </div>

  <div class="mt-4">
    @include('attendance._calendar_widget', [
      'calMonth' => $calMonth,
      'calYear' => $calYear,
      'calRecords' => $calRecords,
      'calEmployeeId' => $employee->id,
      'calRoute' => route('employees.show', $employee->id),
    ])
  </div>
@endsection
