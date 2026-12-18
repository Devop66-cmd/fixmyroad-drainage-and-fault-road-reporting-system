@extends('layouts.app')
@section('content')
<div class="container stack-lg">
  <div class="page-header">
    <div><div class="page-eyebrow">Field Engineering Dispatch · Kansanga</div><h1 class="page-title">Field Officer Work Orders</h1></div>
    <a href="/map" class="btn btn-dark">Open Kansanga Fault Map</a>
  </div>
  <h2 class="section-title">Active Road & Drainage Repairs ({{ count($orders) }})</h2>
  @forelse($orders as $r)
    <form method="POST" action="/field" class="card stack-sm">
      @csrf
      <input type="hidden" name="action" value="update_work_order">
      <input type="hidden" name="report_id" value="{{ $r['id'] }}">
      <strong>{{ $r['id'] }} · {{ $r['title'] }}</strong>
      <div class="text-xs text-muted">{{ $r['location'] }} · Crew: {{ $r['assigned_officer'] ?: 'Unassigned' }}</div>
      <select name="status" class="form-control">
        @foreach(['Pending','In Progress','Resolved'] as $st)<option {{ $r['status']===$st?'selected':'' }}>{{ $st }}</option>@endforeach
      </select>
      <input name="progress_note" required class="form-control" placeholder="Progress note">
      <button class="btn btn-primary" type="submit">Save Field Update</button>
    </form>
  @empty
    <div class="card text-sm text-muted">{{ $allCrews ? 'No active work orders are available.' : 'No open work orders are assigned to you.' }}</div>
  @endforelse
  <h2 class="section-title">Preventive Drainage & Road Maintenance Cycles</h2>
  @forelse($tasks as $pm)
    <form method="POST" action="/field" class="card stack-sm">
      @csrf
      <input type="hidden" name="action" value="complete_maintenance">
      <input type="hidden" name="task_id" value="{{ $pm['id'] }}">
      <strong>{{ $pm['id'] }} · {{ $pm['title'] }}</strong>
      <div class="text-xs">Assigned: {{ $pm['assigned_officer'] }}</div>
      <input name="silt_cleared_kg" type="number" min="0" class="form-control" placeholder="Silt cleared (kg)">
      <input name="notes" required class="form-control" placeholder="Inspection notes">
      <button class="btn btn-success" type="submit">Complete Inspection Cycle</button>
    </form>
  @empty
    <p class="text-sm text-muted">{{ $allCrews ? 'No open maintenance cycles are available.' : 'No open maintenance cycles are assigned to you.' }}</p>
  @endforelse
</div>
@endsection
