@extends('layouts.app')
@section('title', 'Create Project')
@section('subtitle', 'Add a new IT project with timeline, priority, budget, and technology stack.')

@section('actions')
  <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Projects
  </a>
@endsection

@section('content')
  <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data">
    @csrf
    @include('projects._form', ['project' => null])
  </form>
@endsection
