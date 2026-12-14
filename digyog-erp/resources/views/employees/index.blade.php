@extends('layouts.app')
@section('title', 'Employees')
@section('subtitle', 'Complete MySQL employee directory for Digyog IT Solutions.')
@section('actions')
  <a href="{{ route('employees.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Add Employee</a>
@endsection

@section('content')
  <div class="card">
    <div class="table-toolbar">
      <form method="GET" class="d-flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name, code, email...">
        <button class="btn btn-sm btn-outline-primary">Search</button>
      </form>
      <span class="fs-12 text-muted">{{ $employees->count() }} employees in digiyogerp</span>
    </div>
    <div class="table-responsive">
      <table class="table table-erp">
        <thead><tr><th>Code</th><th>Employee</th><th>Phone</th><th>Department</th><th>Joining</th><th>Monthly Ref (₹)</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          @foreach($employees as $e)
          <tr>
            <td class="fw-600">{{ $e->employee_code }}</td>
            <td><div class="d-flex align-items-center gap-2"><span class="avatar avatar-sm" style="background:{{ $e->avatar_color }};">{{ strtoupper(substr($e->first_name,0,1).substr($e->last_name,0,1)) }}</span><div><a href="{{ route('employees.show', $e->id) }}" class="fw-600 text-body">{{ $e->first_name }} {{ $e->last_name }}</a><div class="fs-11 text-muted">{{ $e->email }}</div></div></div></td>
            <td>{{ $e->phone }}</td>
            <td>{{ $e->department_name ?? '—' }}</td>
            <td>{{ \Carbon\Carbon::parse($e->joining_date)->format('d-m-Y') }}</td>
            <td class="tabular-nums">₹{{ number_format($e->monthly_salary) }}</td>
            <td><span class="badge-soft badge-soft-{{ $e->status === 'Active' ? 'success' : 'info' }}">{{ $e->status }}</span></td>
            <td class="d-flex gap-1">
              <a href="{{ route('employees.show', $e->id) }}" class="btn btn-sm btn-outline-primary">View</a>
              <form method="POST" action="{{ route('employees.destroy', $e->id) }}" onsubmit="return confirm('Delete employee?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endsection
