@extends('layouts.app')
@section('title', 'Employee Attendance Calendar')
@section('subtitle', 'Monthly visual attendance breakdown with manual entry and correction tags.')

@section('content')
  @include('attendance._nav')

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3">
      <form method="GET" action="{{ route('attendance.calendar') }}" class="row g-2 align-items-end">
        @if(!$isEmployee)
          <div class="col-md-4">
            <label class="form-label fs-12 mb-1">Employee</label>
            <select name="employee_id" class="form-select form-select-sm">
              @foreach($employees as $empOpt)
                <option value="{{ $empOpt->id }}" @selected($selectedEmployeeId == $empOpt->id)>
                  {{ $empOpt->first_name }} {{ $empOpt->last_name }} ({{ $empOpt->employee_code }})
                </option>
              @endforeach
            </select>
          </div>
        @endif
        <div class="col-md-3 col-6">
          <label class="form-label fs-12 mb-1">Month</label>
          <select name="month" class="form-select form-select-sm">
            @for($m = 1; $m <= 12; $m++)
              <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create(null, $m)->format('F') }}</option>
            @endfor
          </select>
        </div>
        <div class="col-md-2 col-6">
          <label class="form-label fs-12 mb-1">Year</label>
          <select name="year" class="form-select form-select-sm">
            @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
              <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
            @endfor
          </select>
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Load Calendar</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fw-bold">{{ $startOfMonth->format('F Y') }}</span>
      <div class="d-flex flex-wrap gap-2 fs-11">
        <span class="badge-soft badge-soft-success">Present</span>
        <span class="badge-soft badge-soft-warning">Late / Half Day</span>
        <span class="badge-soft badge-soft-danger">Absent</span>
        <span class="badge-soft badge-soft-info">Leave</span>
        <span class="badge bg-primary text-white">MANUAL ENTRY</span>
        <span class="badge bg-warning text-dark">CORRECTED</span>
      </div>
    </div>
    <div class="card-body p-3">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0" style="table-layout:fixed;min-width:760px;">
          <thead>
            <tr class="text-center fs-12 text-muted">
              <th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
            </tr>
          </thead>
          <tbody>
            @php $cell = 0; @endphp
            <tr>
              @for($i = 0; $i < $startWeekday; $i++, $cell++)
                <td class="bg-light-subtle" style="height:104px;"></td>
              @endfor

              @for($d = 1; $d <= $daysInMonth; $d++, $cell++)
                @if($cell > 0 && $cell % 7 === 0)
                  </tr><tr>
                @endif
                @php
                  $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                  $rec = $records->get($dateStr);
                  $tone = $rec ? match($rec->status) {
                    'Present' => 'success',
                    'Late', 'Half Day' => 'warning',
                    'Absent' => 'danger',
                    'Leave', 'On Leave' => 'info',
                    default => 'secondary',
                  } : null;
                @endphp
                <td class="align-top p-2" style="height:104px;">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold fs-12">{{ $d }}</span>
                    @if($rec && auth()->user()->hasPermission('attendance.manage'))
                      <a href="{{ route('attendance.edit', $rec->id) }}" class="fs-11 text-muted" title="Edit"><i class="bi bi-pencil"></i></a>
                    @elseif(!$rec && $selectedEmployeeId && auth()->user()->hasPermission('attendance.manage'))
                      <a href="{{ route('attendance.manual.create', ['employee_id' => $selectedEmployeeId, 'date' => $dateStr]) }}" class="fs-11 text-primary" title="Add Manual"><i class="bi bi-plus-circle"></i></a>
                    @endif
                  </div>
                  @if($rec)
                    <span class="badge-soft badge-soft-{{ $tone }} d-inline-block mb-1 fs-10">{{ $rec->status }}</span>
                    @if($rec->net_minutes > 0)
                      <div class="fs-11 text-muted tabular-nums">{{ intdiv($rec->net_minutes, 60) }}h {{ $rec->net_minutes % 60 }}m</div>
                    @endif
                    @if($rec->entry_type === 'MANUAL ENTRY')
                      <span class="badge bg-primary text-white fs-9">MANUAL</span>
                    @elseif($rec->entry_type === 'CORRECTED')
                      <span class="badge bg-warning text-dark fs-9">CORRECTED</span>
                    @endif
                  @endif
                </td>
              @endfor

              @while($cell % 7 !== 0)
                <td class="bg-light-subtle" style="height:104px;"></td>
                @php $cell++; @endphp
              @endwhile
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
