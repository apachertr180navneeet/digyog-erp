@extends('layouts.app')
@section('title', 'Performance & Efficiency')
@section('subtitle', 'Configurable 100% weighted model — longer working hours are NOT treated as higher productivity.')
@section('content')
  <div class="card mb-4"><div class="card-header">Configure Efficiency Weights (Must Total 100%)</div><div class="card-body">
    <form method="POST" action="{{ route('performance.weights') }}" class="row g-3 align-items-end">@csrf
      @foreach($weights as $w)
        <div class="col-md-2"><label class="form-label fs-12">{{ $w->metric_label }} (%)</label><input type="number" name="weights[{{ $w->metric_key }}]" value="{{ $w->weight_percent }}" class="form-control" required></div>
      @endforeach
      <div class="col-md-2"><button class="btn btn-primary w-100">Save Weights</button></div>
    </form>
  </div></div>
  <div class="card"><div class="card-header">Org Efficiency Breakdown</div><div class="card-body"><div data-chart="efficiency-breakdown" style="min-height:280px;"></div></div></div>
@endsection
