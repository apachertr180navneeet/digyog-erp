@extends('layouts.app')
@section('title', 'Add Employee')
@section('subtitle', 'Create a new employee account in MySQL digiyogerp (auto-creates user login & leave balances).')

@section('content')
  <div class="card"><div class="card-body">
    <form method="POST" action="{{ route('employees.store') }}" class="row g-3">
      @csrf
      <div class="col-md-4"><label class="form-label required">Employee Code</label><input type="text" name="employee_code" value="{{ old('employee_code', $nextCode) }}" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label required">First Name</label><input type="text" name="first_name" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label required">Last Name</label><input type="text" name="last_name" class="form-control" required></div>
      <div class="col-md-6"><label class="form-label required">Work Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="col-md-6"><label class="form-label">Phone (+91)</label><input type="text" name="phone" class="form-control" placeholder="+91 98XXX XXXXX"></div>
      <div class="col-md-4"><label class="form-label required">Joining Date</label><input type="date" name="joining_date" value="{{ now()->toDateString() }}" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label">Department</label><select name="department_id" class="form-select">@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label">Designation</label><select name="designation_id" class="form-select">@foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->title }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label">Role</label><select name="role_id" class="form-select">@foreach($roles as $r)<option value="{{ $r->id }}" @selected($r->slug==='employee')>{{ $r->name }}</option>@endforeach</select></div>
      <div class="col-md-4"><label class="form-label required">Monthly Salary Reference (INR)</label><input type="number" name="monthly_salary" class="form-control" value="75000" required></div>
      <div class="col-md-4"><label class="form-label">Skills</label><input type="text" name="skills" class="form-control" placeholder="Laravel, React, MySQL"></div>
      <div class="col-12 d-flex justify-content-end gap-2 pt-3 border-top">
        <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">Save Employee</button>
      </div>
    </form>
  </div></div>
@endsection
