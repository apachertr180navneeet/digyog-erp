@extends('layouts.app')
@section('title', 'Company Calendar')
@section('subtitle', 'Events, public holidays, and employee leaves.')
@section('actions')
  @if(auth()->user()->hasPermission('attendance.view') || auth()->user()->hasPermission('attendance.mark'))
    <a href="{{ route('attendance.calendar') }}" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-calendar3 me-1"></i>Attendance Calendar
    </a>
  @endif
@endsection
@section('content')
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Upcoming Events</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Event</th><th>Category</th></tr></thead><tbody>@forelse($events as $e)<tr><td>{{ \Carbon\Carbon::parse($e->start_date)->format('d-m-Y') }}</td><td class="fw-600">{{ $e->title }}</td><td><span class="badge-soft badge-soft-primary">{{ $e->category }}</span></td></tr>@empty<tr><td colspan="3" class="text-muted text-center py-4">No events scheduled.</td></tr>@endforelse</tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">Public Holidays ({{ now('Asia/Kolkata')->year }})</div><div class="table-responsive"><table class="table table-erp"><thead><tr><th>Date</th><th>Holiday</th><th>Type</th></tr></thead><tbody>@forelse($holidays as $h)<tr><td>{{ \Carbon\Carbon::parse($h->holiday_date)->format('d-m-Y') }}</td><td class="fw-600">{{ $h->name }}</td><td><span class="badge-soft badge-soft-success">{{ $h->type }}</span></td></tr>@empty<tr><td colspan="3" class="text-muted text-center py-4">No holidays configured.</td></tr>@endforelse</tbody></table></div></div></div>
    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span class="fw-bold"><i class="bi bi-calendar2-minus text-warning me-2"></i>Employee Leaves (Approved &amp; Pending)</span>
          <span class="badge-soft badge-soft-primary">{{ ($leaves ?? collect())->count() }} Leave(s)</span>
        </div>
        <div class="table-responsive">
          <table class="table table-erp mb-0">
            <thead>
              <tr>
                <th>Code</th>
                <th>Employee</th>
                <th>Leave Type</th>
                <th>Dates &amp; Days</th>
                <th>Stage</th>
              </tr>
            </thead>
            <tbody>
              @forelse(($leaves ?? collect()) as $lv)
                @php
                  $lvTone = match($lv->stage) {
                    'Final Approved' => 'success',
                    'HR Pending' => 'info',
                    default => 'warning',
                  };
                @endphp
                <tr>
                  <td><span class="code-pill">{{ $lv->request_code }}</span></td>
                  <td class="fw-600">{{ $lv->first_name }} {{ $lv->last_name }} <span class="fs-11 text-muted">({{ $lv->employee_code }})</span></td>
                  <td>{{ $lv->leave_type_name }} <span class="badge-soft badge-soft-secondary fs-10">{{ $lv->type_code }}</span></td>
                  <td class="tabular-nums fs-12">{{ \Carbon\Carbon::parse($lv->from_date)->format('d-m-Y') }} → {{ \Carbon\Carbon::parse($lv->to_date)->format('d-m-Y') }} <span class="text-muted">({{ $lv->total_days }}d • {{ $lv->day_part }})</span></td>
                  <td><span class="badge-soft badge-soft-{{ $lvTone }}">{{ $lv->stage }}</span></td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-muted text-center py-4">No approved or pending leaves found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
