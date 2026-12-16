@extends('layouts.app')
@section('title', 'Edit Project — ' . $project->code)
@section('subtitle', 'Update project scope, schedule, progress, budget, or status.')

@section('actions')
  <a href="{{ route('projects.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Back to Projects
  </a>
@endsection

@section('content')
  <form method="POST" action="{{ route('projects.update', $project->id) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('projects._form', ['project' => $project])
  </form>
@endsection
