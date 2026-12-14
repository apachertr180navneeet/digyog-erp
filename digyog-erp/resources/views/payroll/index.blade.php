@extends('layouts.app')
@section('title', 'Attendance-Based Payroll')
@section('subtitle', 'FINAL WORKFLOW: HR Draft → Manager Review → HR Final Verification → Locked → Payslips.')

@section('content')
  <div class="policy-banner mb-4"><i class="bi bi-calculator text-primary fs-5"></i><div><strong>Formula:</strong> Per Day = Applicable Monthly Salary / Divisor • Gross = Per Day × Payable Days • Net = Gross + Additional Earnings − Total Deductions. <strong>Locked payroll cannot be silently modified.</strong></div></div>

  @if($activeRun)
  <div class="card mb-4 border-primary"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="d-flex align-items-center gap-2 mb-1">
        <h5 class="fw-bold mb-0">{{ $activeRun->period_label }} Payroll Run</h5>
        <span class="badge-soft badge-soft-{{ $activeRun->status==='Locked'?'success':($activeRun->status==='Rejected'?'danger':'warning') }}">{{ $activeRun->status }}</span>
      </div>
      <div class="fs-13 text-muted">Divisor: <strong>{{ $activeRun->divisor_days }} Days</strong> • Gross: <strong>₹{{ number_format($activeRun->total_gross) }}</strong> • Deductions: <strong>₹{{ number_format($activeRun->total_deductions) }}</strong> • Net: <strong class="text-success">₹{{ number_format($activeRun->total_net) }}</strong></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      @if($activeRun->status === 'Manager Review' || $activeRun->status === 'Draft')
        <form method="POST" action="{{ route('payroll.manager-approve', $activeRun->id) }}">@csrf<button class="btn btn-primary">Manager Approve → HR</button></form>
      @elseif($activeRun->status === 'HR Final Pending')
        <form method="POST" action="{{ route('payroll.hr-approve', $activeRun->id) }}">@csrf<button class="btn btn-success">HR Final Approve &amp; Lock</button></form>
      @endif
      @if($activeRun->status !== 'Locked')
        <form method="POST" action="{{ route('payroll.reject', $activeRun->id) }}">@csrf<button class="btn btn-outline-danger">Reject / Return</button></form>
      @else
        <span class="badge-soft badge-soft-success px-3 py-2"><i class="bi bi-lock-fill me-1"></i>Payroll Locked (Immutable)</span>
      @endif
    </div>
  </div></div>
  @endif

  <div class="card mb-4"><div class="card-header">Employee Salary Calculation Breakdown ({{ $activeRun?->period_label }})</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Emp ID</th><th>Employee</th><th>Monthly (₹)</th><th>Per Day (₹)</th><th>Payable Days</th><th>Gross (₹)</th><th>Deductions (₹)</th><th>Net (₹)</th><th>Payslip</th></tr></thead>
    <tbody>
      @foreach($items as $it)<tr>
        <td class="fw-600">{{ $it->employee_code }}</td>
        <td>{{ $it->first_name }} {{ $it->last_name }}</td>
        <td class="tabular-nums">₹{{ number_format($it->monthly_salary) }}</td>
        <td class="tabular-nums">₹{{ number_format($it->per_day_salary, 2) }}</td>
        <td>{{ $it->payable_days }}</td>
        <td class="tabular-nums">₹{{ number_format($it->gross_payable) }}</td>
        <td class="tabular-nums text-danger">-₹{{ number_format($it->total_deductions) }}</td>
        <td class="fw-600 text-success tabular-nums">₹{{ number_format($it->net_salary) }}</td>
        <td><a href="{{ route('payroll.payslip', $it->id) }}" class="btn btn-sm btn-outline-primary">View Slip</a></td>
      </tr>@endforeach
    </tbody>
  </table></div></div>
@endsection
