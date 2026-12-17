@extends('layouts.app')
@section('content')
<div class="container stack-lg">
  <div class="page-header">
    <h1 class="page-title">Public Road & Drainage Transparency Ledger</h1>
    <a class="btn btn-success" href="/public-data?export=csv&status={{ urlencode($status) }}&category={{ urlencode($category) }}&q={{ urlencode($search) }}">Download Open Data CSV</a>
  </div>
  <div class="grid-3">
    <div class="kpi-card"><div class="kpi-label">Logged Faults</div><div class="kpi-value">{{ $total }}</div></div>
    <div class="kpi-card"><div class="kpi-label">Resolved</div><div class="kpi-value">{{ $resolved }}</div></div>
    <div class="kpi-card"><div class="kpi-label">Resolution Rate</div><div class="kpi-value">{{ $rate }}%</div></div>
  </div>
  <form method="GET" class="filter-bar">
    <input name="q" value="{{ $search }}" class="form-control" placeholder="Search">
    <select name="status" class="form-control"><option>All</option>@foreach(['Pending','In Progress','Resolved','Rejected'] as $st)<option {{ $status===$st?'selected':'' }}>{{ $st }}</option>@endforeach</select>
    <button class="btn btn-dark" type="submit">Filter</button>
  </form>
  @foreach($reports as $r)
    <a class="report-row" href="/track?id={{ urlencode($r['id']) }}"><span>{{ $r['id'] }} · {{ $r['title'] }}</span><span class="badge">{{ $r['status'] }}</span></a>
  @endforeach
</div>
@endsection
