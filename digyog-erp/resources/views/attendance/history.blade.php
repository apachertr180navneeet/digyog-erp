@extends('layouts.app')
@section('title', 'Attendance Modification History')
@section('subtitle', 'Immutable audit trail of all manual entries, corrections, and approved requests.')

@section('content')
  @include('attendance._nav')

  <div class="card border-0 shadow-sm">
    <div class="table-toolbar">
      <span class="fw-bold fs-14">Audit Logs ({{ $logs->count() }})</span>
      <form method="GET" action="{{ route('attendance.history') }}" class="d-flex flex-wrap gap-2">
        <select name="employee_id" class="form-select form-select-sm" style="width:auto;min-width:170px;">
          <option value="">All Employees</option>
          @foreach($employees as $emp)
            <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>{{ $emp->first_name }} {{ $emp->last_name }}</option>
          @endforeach
        </select>
        <input type="date" name="date" class="form-control form-control-sm" value="{{ request('date') }}" style="width:auto;">
        <select name="source" class="form-select form-select-sm" style="width:auto;">
          <option value="">All Sources</option>
          @foreach(['Manual', 'Approved Request', 'Mobile App', 'Web'] as $src)
            <option value="{{ $src }}" @selected(request('source') === $src)>{{ $src }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if(request()->hasAny(['employee_id', 'date', 'source']))
          <a href="{{ route('attendance.history') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
      </form>
    </div>

    <div class="table-responsive">
      <table class="table table-erp" id="attHistoryTbl">
        <thead>
          <tr>
            <th>Modified At (IST)</th>
            <th>Employee</th>
            <th>Att. Date</th>
            <th>Previous</th>
            <th>Updated</th>
            <th>Updated By</th>
            <th>Source</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          @forelse($logs as $log)
            <tr>
              <td class="fs-12 tabular-nums">{{ \Carbon\Carbon::parse($log->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('d-m-Y h:i A') }}</td>
              <td>
                <div class="fw-600">{{ $log->employee->first_name ?? '' }} {{ $log->employee->last_name ?? '' }}</div>
                <div class="fs-11 text-muted">{{ $log->employee->employee_code ?? '' }}</div>
              </td>
              <td class="tabular-nums fw-600">{{ \Carbon\Carbon::parse($log->attendance_date)->format('d-m-Y') }}</td>
              <td class="fs-11 tabular-nums">
                <div><strong>{{ $log->previous_status ?? 'None' }}</strong></div>
                <div class="text-muted">
                  {{ $log->previous_check_in ? \Carbon\Carbon::parse($log->previous_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}
                  →
                  {{ $log->previous_check_out ? \Carbon\Carbon::parse($log->previous_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}
                </div>
              </td>
              <td class="fs-11 tabular-nums">
                <div><strong class="text-primary">{{ $log->updated_status }}</strong></div>
                <div>
                  {{ $log->updated_check_in ? \Carbon\Carbon::parse($log->updated_check_in, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}
                  →
                  {{ $log->updated_check_out ? \Carbon\Carbon::parse($log->updated_check_out, 'UTC')->setTimezone('Asia/Kolkata')->format('h:i A') : '—' }}
                </div>
              </td>
              <td class="fs-12">{{ $log->updater->name ?? 'System' }}</td>
              <td>
                <span class="badge-soft badge-soft-secondary">{{ $log->source }}</span>
              </td>
              <td class="fs-12">{{ $log->reason }}</td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No manual attendance modifications recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
