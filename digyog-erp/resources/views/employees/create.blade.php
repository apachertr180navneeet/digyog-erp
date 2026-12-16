@extends('layouts.app')
@section('title', 'Add Employee')
@section('subtitle', 'Onboard a new employee with department, role, manager, and compensation details.')

@section('actions')
  <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Employees
  </a>
@endsection

@section('content')
  <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data">
    @csrf
    @include('employees._form', ['employee' => null])
  </form>
@endsection
