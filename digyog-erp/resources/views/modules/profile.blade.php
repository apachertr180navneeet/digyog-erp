@extends('layouts.app')
@section('title', 'My Profile')
@section('subtitle', auth()->user()->name . ' • ' . auth()->user()->roleName())
@section('content')
  <div class="card"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    <div class="avatar avatar-xl" style="background:var(--dyg-primary-gradient);">{{ strtoupper(substr($user->name,0,2)) }}</div>
    <div>
      <h4 class="fw-bold mb-1">{{ $user->name }}</h4>
      <div class="text-muted fs-13">{{ $user->email }} • Role: <strong>{{ $user->roleName() }}</strong></div>
      @if($employee)<div class="fs-13 mt-1">Employee ID: <strong>{{ $employee->employee_code }}</strong> • Phone: {{ $employee->phone }}</div>@endif
    </div>
  </div></div>
@endsection
