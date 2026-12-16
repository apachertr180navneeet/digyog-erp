@extends('layouts.app')
@section('title', 'Monthly Attendance Report')
@section('subtitle', 'Monthly attendance summary synchronized with manual corrections and payroll.')

@section('content')
  @include('attendance._nav')

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <form method="GET" action="{{ route('attendance.monthly-report') }}" class="d-flex flex-wrap align-items-center gap-2">
        <select name="month" class="form-select form-select-sm" style="width:auto;">
          @for($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" @selected($month == $m)>{{ \Carbon\Carbon::create(null, $m)->format('F') }}</option>
          @endfor
        </select>
        <select name="year" class="form-select form-select-sm" style="width:auto;">
          @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
            <option value="{{ $y }}" @selected($year == $y)>{{ $y }}</option>
          @endfor
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Generate</button>
      </form>
      @if($isLocked)
        <span class="badge bg-danger text-white"><i class="bi bi-lock-fill me-1"></i>Payroll Finalized &amp; Locked</span>
      @else
        <span class="badge-soft badge-soft-success"><i class="bi bi-unlock me-1"></i>Payroll Open for Reconciliation</span>
      @endif
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table table-erp" id="monthlyAttTbl">
        <thead>
          <tr>
            <th>Emp ID</th>
            <th>Employee</th>
            <th>Present</th>
            <th>Half Day</th>
            <th>Absent</th>
            <th>Leave</th>
            <th>Holiday</th>
            <th>Manual / Corrected</th>
            <th>Net Hours</th>
            <th>Payable Days</th>
          </tr>
        </thead>
        <tbody>
          @forelse($rows as $r)
            <tr>
              <td><span class="code-pill">{{ $r->employee->employee_code }}</span></td>
              <td>
                <div class="fw-600">{{ $r->employee->first_name }} {{ $r->employee->last_name }}</div>
                <div class="fs-11 text-muted">{{ $r->employee->dept_name ?? '—' }}</div>
              </td>
              <td class="fw-600 text-success tabular-nums">{{ $r->present }}</td>
              <td class="fw-600 text-warning tabular-nums">{{ $r->half_day }}</td>
              <td class="fw-600 text-danger tabular-nums">{{ $r->absent }}</td>
              <td class="tabular-nums">{{ $r->leave }}</td>
              <td class="tabular-nums">{{ $r->holiday }}</td>
              <td>
                @if($r->manual_count > 0)
                  <span class="badge bg-primary text-white fs-10">{{ $r->manual_count }} Manual</span>
                @endif
                @if($r->corrected_count > 0)
                  <span class="badge bg-warning text-dark fs-10">{{ $r->corrected_count }} Corrected</span>
                @endif
                @if($r->manual_count === 0 && $r->corrected_count === 0)
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td class="tabular-nums fw-600">{{ intdiv($r->net_minutes, 60) }}h {{ $r->net_minutes % 60 }}m</td>
              <td class="tabular-nums fw-bold text-primary">{{ number_format($r->payable_days, 1) }}</td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-center text-muted py-4">No employees found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
