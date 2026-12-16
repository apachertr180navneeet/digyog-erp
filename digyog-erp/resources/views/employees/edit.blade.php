@extends('layouts.app')
@section('title', 'Edit Employee — ' . $employee->employee_code)
@section('subtitle', 'Update profile, organization details, access role, or monthly salary reference.')

@section('actions')
  <a href="{{ route('employees.show', $employee->id) }}" class="btn btn-sm btn-outline-primary">
    <i class="bi bi-eye me-1"></i>View Profile
  </a>
  <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back
  </a>
@endsection

@section('content')
  <form method="POST" action="{{ route('employees.update', $employee->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('employees._form', ['employee' => $employee])
  </form>
@endsection
