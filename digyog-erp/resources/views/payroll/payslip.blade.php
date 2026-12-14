@extends('layouts.app')
@section('title', 'Payslip — ' . $item->period_label)
@section('subtitle', $item->employee_code . ' • Attendance-Based Salary Slip')
@section('actions')<button class="btn btn-sm btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print / Save PDF</button><a href="{{ route('payroll.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>@endsection

@section('content')
  <div class="card"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between pb-3 mb-3 border-bottom">
      <div><h4 class="fw-bold mb-0">Digyog IT Solutions Pvt. Ltd.</h4><div class="fs-12 text-muted">Pune, Maharashtra, India • MySQL Live Payslip</div></div>
      <div class="text-end"><div class="fw-bold">PAYSLIP — {{ strtoupper($item->period_label) }}</div><span class="badge-soft badge-soft-{{ $item->is_locked?'success':'warning' }}">{{ $item->is_locked ? 'Locked & Final' : $item->run_status }}</span></div>
    </div>
    <div class="row g-2 fs-13 mb-4">
      <div class="col-md-4"><span class="text-muted">Employee:</span> <strong>{{ $item->first_name }} {{ $item->last_name }} ({{ $item->employee_code }})</strong></div>
      <div class="col-md-4"><span class="text-muted">Department:</span> <strong>{{ $item->dept_name ?? 'Digyog' }}</strong></div>
      <div class="col-md-4"><span class="text-muted">Payable Days:</span> <strong>{{ $item->payable_days }} / {{ $item->divisor_days }}</strong></div>
    </div>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><table class="table table-bordered table-sm"><thead><tr><th>Calculation</th><th class="text-end">Amount (₹)</th></tr></thead><tbody>
        <tr><td>Monthly Salary Reference</td><td class="text-end">{{ number_format($item->monthly_salary, 2) }}</td></tr>
        <tr><td>Per Day Salary (÷ {{ $item->divisor_days }})</td><td class="text-end">{{ number_format($item->per_day_salary, 2) }}</td></tr>
        <tr class="fw-bold"><td>Gross Payable (× {{ $item->payable_days }} days)</td><td class="text-end">{{ number_format($item->gross_payable, 2) }}</td></tr>
      </tbody></table></div>
      <div class="col-md-6"><table class="table table-bordered table-sm"><thead><tr><th>Deductions</th><th class="text-end">Amount (₹)</th></tr></thead><tbody>
        <tr><td>PF / PT / Statutory Deductions</td><td class="text-end">{{ number_format($item->total_deductions, 2) }}</td></tr>
        <tr class="fw-bold"><td>Total Deductions</td><td class="text-end">{{ number_format($item->total_deductions, 2) }}</td></tr>
      </tbody></table></div>
    </div>
    <div class="p-3 rounded bg-success bg-opacity-10 d-flex justify-content-between align-items-center">
      <strong class="fs-15">Net Salary Payable</strong><strong class="fs-4 text-success">₹{{ number_format($item->net_salary, 2) }}</strong>
    </div>
  </div></div>
@endsection
