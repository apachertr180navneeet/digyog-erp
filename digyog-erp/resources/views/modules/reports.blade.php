@extends('layouts.app')
@section('title', 'Reports')
@section('subtitle', 'Executive visual reports powered by ApexCharts.')
@section('content')
  <div class="row g-3">
    <div class="col-lg-6"><div class="card"><div class="card-header">Monthly Task Completion</div><div class="card-body"><div data-chart="monthly-tasks" style="min-height:270px;"></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Attendance Analytics</div><div class="card-body"><div data-chart="attendance-analytics" style="min-height:270px;"></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Project Progress</div><div class="card-body"><div data-chart="project-progress" style="min-height:270px;"></div></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header">Payroll Trend</div><div class="card-body"><div data-chart="payroll-trend" style="min-height:270px;"></div></div></div></div>
  </div>
@endsection
