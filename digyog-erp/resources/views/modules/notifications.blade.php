@extends('layouts.app')
@section('title', 'Notifications')
@section('subtitle', 'Alerts for attendance, tasks, leaves, payroll & daily reports.')
@section('content')
  <div class="card"><div class="list-group list-group-flush">
    @foreach($notifications as $n)
      <a href="{{ $n->link_url ?? '#' }}" class="list-group-item list-group-item-action py-3">
        <div class="d-flex justify-content-between"><strong class="fs-13">{{ $n->title }}</strong><span class="badge-soft badge-soft-primary">{{ $n->category }}</span></div>
        <div class="fs-12 text-muted mt-1">{{ $n->message }}</div>
      </a>
    @endforeach
  </div></div>
@endsection
