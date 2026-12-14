@extends('layouts.app')
@section('title', 'Leave Management')
@section('subtitle', 'FINAL WORKFLOW: Employee → Manager → HR → Final Approval (balance updates ONLY after final HR approval).')

@section('content')
  <div class="card mb-4"><div class="card-body py-3"><div class="workflow-stepper">
    <span class="workflow-step done"><span class="step-num">1</span>Employee Applied</span><i class="bi bi-arrow-right workflow-arrow"></i>
    <span class="workflow-step active"><span class="step-num">2</span>Manager Review</span><i class="bi bi-arrow-right workflow-arrow"></i>
    <span class="workflow-step active"><span class="step-num">3</span>HR Final Review</span><i class="bi bi-arrow-right workflow-arrow"></i>
    <span class="workflow-step"><span class="step-num">4</span>Balance Updated</span>
  </div></div></div>

  <div class="row g-3 mb-4">
    @foreach($balances as $b)
      <div class="col-md-4"><div class="kpi-card"><div class="kpi-top"><div><div class="kpi-label">{{ $b->type_name }} ({{ $b->code }})</div><div class="kpi-value">{{ $b->available }} Days</div></div><div class="kpi-icon info"><i class="bi bi-calendar2-heart"></i></div></div><div class="kpi-meta">Allocated: {{ $b->allocated }} • Used: {{ $b->used }}</div></div></div>
    @endforeach
  </div>

  <div class="card mb-4"><div class="card-header">Apply for Leave</div><div class="card-body">
    <form method="POST" action="{{ route('leaves.store') }}" class="row g-3">@csrf
      <div class="col-md-3"><label class="form-label">Leave Type</label><select name="leave_type_id" class="form-select">@foreach($leaveTypes as $lt)<option value="{{ $lt->id }}">{{ $lt->name }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label">From Date</label><input type="date" name="from_date" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">To Date</label><input type="date" name="to_date" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label">Duration</label><select name="day_part" class="form-select"><option>Full Day</option><option>First Half</option><option>Second Half</option></select></div>
      <div class="col-md-9"><input type="text" name="reason" class="form-control" placeholder="Reason for leave..." required></div>
      <div class="col-md-3"><button class="btn btn-primary w-100">Submit Leave Request</button></div>
    </form>
  </div></div>

  <div class="card"><div class="card-header">Leave Approval Queue (MySQL Live)</div><div class="table-responsive"><table class="table table-erp">
    <thead><tr><th>Req</th><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Stage</th><th>Balance Deducted?</th><th>Actions</th></tr></thead>
    <tbody>
      @foreach($requests as $r)<tr>
        <td class="fw-600">{{ $r->request_code }}</td>
        <td>{{ $r->first_name }} {{ $r->last_name }}</td>
        <td>{{ $r->leave_type_name }}</td>
        <td>{{ \Carbon\Carbon::parse($r->from_date)->format('d-m-Y') }} → {{ \Carbon\Carbon::parse($r->to_date)->format('d-m-Y') }}</td>
        <td>{{ $r->total_days }}</td>
        <td><span class="badge-soft badge-soft-{{ $r->stage==='Final Approved'?'success':($r->stage==='Rejected'?'danger':($r->stage==='HR Pending'?'info':'warning')) }}">{{ $r->stage }}</span></td>
        <td>{!! $r->balance_deducted ? '<span class="badge-soft badge-soft-success">Yes (HR Final)</span>' : '<span class="badge-soft badge-soft-secondary">Not Yet</span>' !!}</td>
        <td class="d-flex gap-1">
          @if($r->stage === 'Manager Pending')
            <form method="POST" action="{{ route('leaves.manager-approve', $r->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">Mgr Approve → HR</button></form>
          @elseif($r->stage === 'HR Pending')
            <form method="POST" action="{{ route('leaves.hr-approve', $r->id) }}">@csrf<button class="btn btn-sm btn-success">HR Final Approve</button></form>
          @endif
          @if(in_array($r->stage, ['Manager Pending','HR Pending']))
            <form method="POST" action="{{ route('leaves.reject', $r->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Reject</button></form>
          @endif
        </td>
      </tr>@endforeach
    </tbody>
  </table></div></div>
@endsection
