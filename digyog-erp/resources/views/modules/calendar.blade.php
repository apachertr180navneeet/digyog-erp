@extends('layouts.app')
@section('title', 'Company Calendar')
@section('subtitle', 'Events, milestones & public holidays from MySQL digiyogerp.')
@section('content')
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Upcoming Events</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Event</th><th>Category</th></tr></thead><tbody>@foreach($events as $e)<tr><td>{{ \Carbon\Carbon::parse($e->start_date)->format('d-m-Y') }}</td><td class="fw-600">{{ $e->title }}</td><td><span class="badge-soft badge-soft-primary">{{ $e->category }}</span></td></tr>@endforeach</tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Public Holidays (2026)</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Holiday</th><th>Type</th></tr></thead><tbody>@foreach($holidays as $h)<tr><td>{{ \Carbon\Carbon::parse($h->holiday_date)->format('d-m-Y') }}</td><td class="fw-600">{{ $h->name }}</td><td><span class="badge-soft badge-soft-success">{{ $h->type }}</span></td></tr>@endforeach</tbody></table></div></div></div>
  </div>
@endsection
