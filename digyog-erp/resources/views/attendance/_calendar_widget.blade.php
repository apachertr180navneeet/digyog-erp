@php
  $calStart = \Carbon\Carbon::create($calYear, $calMonth, 1, 0, 0, 0, 'Asia/Kolkata');
  $calDaysInMonth = $calStart->daysInMonth;
  $calStartWeekday = $calStart->dayOfWeek;
  $calActionUrl = $calRoute ?? url()->current();
  $calTodayStr = \Carbon\Carbon::now('Asia/Kolkata')->toDateString();

  $cntPresent = $calRecords->filter(fn ($r) => in_array($r->status, ['Present', 'Late'], true))->count();
  $cntAbsent = $calRecords->filter(fn ($r) => $r->status === 'Absent')->count();
  $cntLeave = $calRecords->filter(fn ($r) => in_array($r->status, ['Leave', 'On Leave'], true))->count();
  $cntHalf = $calRecords->filter(fn ($r) => $r->status === 'Half Day')->count();
@endphp

<style>
  .att-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 8px;
  }
  .att-cal-dow {
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--dyg-text-muted, #64748B);
    padding: 4px 0 6px;
  }
  .att-cal-cell {
    min-height: 94px;
    border-radius: 10px;
    border: 1px solid var(--dyg-border, #E2E8F0);
    background: var(--dyg-surface, #FFFFFF);
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.14s ease, box-shadow 0.14s ease;
  }
  .att-cal-cell:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
  }
  .att-cal-cell.empty {
    background: transparent;
    border-style: dashed;
    opacity: 0.45;
    pointer-events: none;
  }
  .att-cal-cell.is-today {
    box-shadow: 0 0 0 2px #2563EB;
  }
  .att-cal-action {
    opacity: 0.45;
    transition: opacity 0.14s ease;
  }
  .att-cal-cell:hover .att-cal-action {
    opacity: 1;
  }
  @media (max-width: 767px) {
    .att-cal-grid { gap: 4px; }
    .att-cal-cell { min-height: 74px; padding: 6px; }
  }
</style>

<div class="card border-0 shadow-sm overflow-hidden">
  <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-2">
      <span class="kpi-icon primary" style="width:34px;height:34px;font-size:15px;"><i class="bi bi-calendar3"></i></span>
      <div>
        <h6 class="fw-bold mb-0">{{ $calStart->format('F Y') }}</h6>
        <div class="fs-11 text-muted">Attendance &amp; Approved Leaves</div>
      </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <span class="badge rounded-pill px-2 py-1 fs-11 fw-600" style="background:rgba(22,163,74,0.14);color:#15803D;">
        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#16A34A;margin-right:4px;"></span>Present: {{ $cntPresent }}
      </span>
      <span class="badge rounded-pill px-2 py-1 fs-11 fw-600" style="background:rgba(220,38,38,0.14);color:#B91C1C;">
        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#DC2626;margin-right:4px;"></span>Absent: {{ $cntAbsent }}
      </span>
      <span class="badge rounded-pill px-2 py-1 fs-11 fw-600" style="background:rgba(234,179,8,0.22);color:#A16207;">
        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#EAB308;margin-right:4px;"></span>Leave: {{ $cntLeave }}
      </span>
      <span class="badge rounded-pill px-2 py-1 fs-11 fw-600" style="background:rgba(234,88,12,0.16);color:#C2410C;">
        <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#EA580C;margin-right:4px;"></span>Half Day: {{ $cntHalf }}
      </span>

      <form method="GET" action="{{ $calActionUrl }}" class="d-flex align-items-center gap-2 ms-md-2">
        @if(!empty($calEmployeeId) && request()->routeIs('attendance.calendar'))
          <input type="hidden" name="employee_id" value="{{ $calEmployeeId }}">
        @endif
        <select name="month" class="form-select form-select-sm" style="width:auto;min-width:95px;padding-right:2rem;" onchange="this.form.submit()">
          @for($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" @selected($calMonth == $m)>{{ \Carbon\Carbon::create(null, $m)->format('M') }}</option>
          @endfor
        </select>
        <select name="year" class="form-select form-select-sm" style="width:auto;min-width:88px;padding-right:2rem;" onchange="this.form.submit()">
          @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
            <option value="{{ $y }}" @selected($calYear == $y)>{{ $y }}</option>
          @endfor
        </select>
      </form>
    </div>
  </div>

  <div class="p-3">
    <div class="att-cal-grid mb-1">
      <div class="att-cal-dow text-danger">Sun</div>
      <div class="att-cal-dow">Mon</div>
      <div class="att-cal-dow">Tue</div>
      <div class="att-cal-dow">Wed</div>
      <div class="att-cal-dow">Thu</div>
      <div class="att-cal-dow">Fri</div>
      <div class="att-cal-dow">Sat</div>
    </div>

    <div class="att-cal-grid">
      @for($i = 0; $i < $calStartWeekday; $i++)
        <div class="att-cal-cell empty"></div>
      @endfor

      @for($d = 1; $d <= $calDaysInMonth; $d++)
        @php
          $dateStr = sprintf('%04d-%02d-%02d', $calYear, $calMonth, $d);
          $rec = $calRecords->get($dateStr);
          $isToday = $dateStr === $calTodayStr;
          $cellStyle = '';
          $pillStyle = '';
          if ($rec) {
            if (in_array($rec->status, ['Present', 'Late'], true)) {
              $cellStyle = 'background:rgba(22,163,74,0.12);border-color:rgba(22,163,74,0.35);';
              $pillStyle = 'background:#16A34A;color:#FFFFFF;';
            } elseif ($rec->status === 'Absent') {
              $cellStyle = 'background:rgba(220,38,38,0.12);border-color:rgba(220,38,38,0.35);';
              $pillStyle = 'background:#DC2626;color:#FFFFFF;';
            } elseif (in_array($rec->status, ['Leave', 'On Leave'], true)) {
              $cellStyle = 'background:rgba(234,179,8,0.18);border-color:rgba(234,179,8,0.45);';
              $pillStyle = 'background:#EAB308;color:#1E293B;';
            } elseif ($rec->status === 'Half Day') {
              $cellStyle = 'background:rgba(234,88,12,0.14);border-color:rgba(234,88,12,0.38);';
              $pillStyle = 'background:#EA580C;color:#FFFFFF;';
            } elseif ($rec->status === 'Pending Leave') {
              $cellStyle = 'background:rgba(59,130,246,0.08);border-style:dashed;border-color:rgba(59,130,246,0.45);';
              $pillStyle = 'background:rgba(59,130,246,0.15);color:#1D4ED8;';
            } else {
              $cellStyle = 'background:rgba(100,116,139,0.10);border-color:rgba(100,116,139,0.3);';
              $pillStyle = 'background:#64748B;color:#FFFFFF;';
            }
          }
        @endphp
        <div class="att-cal-cell {{ $isToday ? 'is-today' : '' }}" style="{{ $cellStyle }}">
          <div class="d-flex justify-content-between align-items-center">
            <span class="fw-bold fs-12 {{ $isToday ? 'text-primary' : '' }}">{{ $d }}</span>
            @if(!empty($rec->id) && auth()->user()->hasPermission('attendance.manage'))
              <a href="{{ route('attendance.edit', $rec->id) }}" class="att-cal-action fs-11 text-body" title="Edit Attendance"><i class="bi bi-pencil"></i></a>
            @elseif(empty($rec->id) && !empty($calEmployeeId) && auth()->user()->hasPermission('attendance.manage'))
              <a href="{{ route('attendance.manual.create', ['employee_id' => $calEmployeeId, 'date' => $dateStr]) }}" class="att-cal-action fs-11 text-primary" title="Add Manual"><i class="bi bi-plus-circle"></i></a>
            @endif
          </div>

          @if($rec)
            <div class="mt-2">
              <span class="badge rounded-pill fs-10 fw-600 d-inline-block" style="{{ $pillStyle }}padding:2px 8px;">{{ $rec->status }}</span>
              @if(!empty($rec->leave_label))
                <div class="fs-10 text-muted text-truncate mt-1" title="{{ $rec->leave_label }}">{{ $rec->leave_label }}</div>
              @endif
              @if($rec->net_minutes > 0)
                <div class="fs-11 fw-600 tabular-nums mt-1">{{ intdiv($rec->net_minutes, 60) }}h {{ $rec->net_minutes % 60 }}m</div>
              @endif
              @if(($rec->entry_type ?? 'Auto') === 'MANUAL ENTRY')
                <span class="badge bg-primary text-white fs-9 mt-1">MANUAL</span>
              @elseif(($rec->entry_type ?? 'Auto') === 'CORRECTED')
                <span class="badge bg-dark text-white fs-9 mt-1">CORRECTED</span>
              @endif
            </div>
          @endif
        </div>
      @endfor
    </div>
  </div>
</div>
