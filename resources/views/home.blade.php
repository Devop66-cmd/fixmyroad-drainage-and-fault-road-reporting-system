@extends('layouts.app')
@section('content')
@php $viewer = auth()->user(); $rate = $total ? (int) round($resolved / $total * 100) : 0; @endphp
<section class="home-hero">
  <div class="home-hero-inner">
    <div>
      <div class="home-kicker">Kansanga · Makindye · Kampala</div>
      <h1 class="home-title">Report a broken road or a blocked drain.</h1>
      <p class="home-lead">Pin the fault on the Kansanga map, send a photo, and follow the crew until you confirm the repair.</p>
      <div class="flex-wrap-gap" style="margin-top:22px;">
        @if(!$viewer || \App\Support\Portal::can($viewer->toArray(), 'report_fault'))
          <a href="/report" class="btn btn-primary">Report a fault</a>
        @endif
        @if(!$viewer)
          <a href="/login" class="btn btn-outline">Sign in</a>
        @else
          <a href="{{ \App\Support\Portal::home($viewer->role) }}" class="btn btn-outline">Open my desk</a>
        @endif
        <a href="/public-data" class="btn btn-dark">Public ledger</a>
      </div>
    </div>
    <div class="home-logo-wrap">
      <img src="{{ asset('assets/logo.jpg') }}" alt="FixMyRoad logo" class="home-logo" width="280" height="280">
    </div>
  </div>
</section>
<div class="home-stats">
  <div class="home-stat"><strong>{{ $total }}</strong><span>Logged faults</span></div>
  <div class="home-stat"><strong>{{ $resolved }}</strong><span>Resolved</span></div>
  <div class="home-stat"><strong>{{ $active }}</strong><span>Active repairs</span></div>
  <div class="home-stat"><strong>{{ $rate }}%</strong><span>Resolution rate</span></div>
</div>
<section class="home-section">
  <h2 class="section-title" style="margin-bottom:14px;">How a report moves</h2>
  <div class="home-steps">
    <article class="home-step"><div class="home-step-num">1</div><h3>Pin it in Kansanga</h3><p>Drop a GPS pin inside the pilot area. Places outside Kansanga are turned away.</p></article>
    <article class="home-step"><div class="home-step-num">2</div><h3>A crew is assigned</h3><p>A supervisor sends the ticket to a field officer. Watch it on the live map.</p></article>
    <article class="home-step"><div class="home-step-num">3</div><h3>You confirm the fix</h3><p>After the repair you have 48 hours to close the ticket or send it back.</p></article>
  </div>
</section>
<div class="home-section stack-lg">
  @if(count($notices))
    <section class="card stack-md">
      <h2 class="section-title">Active official notices</h2>
      <div class="grid-3">
        @foreach($notices as $n)
          <article class="notice-card stack-sm"><div class="text-xs font-bold">{{ $n['category'] }}</div><h3>{{ $n['title'] }}</h3><p class="text-xs text-muted">{{ $n['message'] }}</p></article>
        @endforeach
      </div>
    </section>
  @endif
  <section class="card stack-md">
    <div class="row-between"><h2 class="section-title">Recent Kansanga reports</h2><a href="/public-data" class="text-xs font-bold text-primary">View all records</a></div>
    @foreach($recent as $r)
      <a href="/track?id={{ urlencode($r['id']) }}" class="report-row">
        <div><strong>{{ $r['title'] }}</strong><div class="text-xs text-muted">{{ $r['id'] }} · {{ $r['location'] }}</div></div>
        <span class="badge">{{ $r['status'] }}</span>
      </a>
    @endforeach
  </section>
</div>
@endsection
