@extends('layouts.app')
@section('content')
<div class="portal-layout">
  <aside class="sidebar">
    <div>
      <div class="sidebar-header">
        <div class="sidebar-role">{{ $user['role'] === 'Local Council' ? 'Local Council' : 'Citizen Portal' }}</div>
        <div class="sidebar-user">{{ $user['name'] }}</div>
        @if(\App\Support\Portal::can($user, 'view_own_reports'))
          <div class="sidebar-sub">{{ $hero['points'] }} Hero Pts · {{ $hero['tier'] }}</div>
        @endif
      </div>
      <nav class="sidebar-nav">
        @if(\App\Support\Portal::can($user, 'view_own_reports'))
          <a class="sidebar-link {{ $scope === 'mine' ? 'active' : '' }}" href="/dashboard?scope=mine"><span>My reports</span><span>{{ $mineCount }}</span></a>
        @endif
        @if(\App\Support\Portal::can($user, 'view_parish_reports'))
          <a class="sidebar-link {{ $scope === 'parish' ? 'active' : '' }}" href="/dashboard?scope=parish"><span>Parish feed</span><span>{{ $allCount }}</span></a>
        @endif
        @if(\App\Support\Portal::can($user, 'view_community_feed'))
          <a class="sidebar-link {{ $scope === 'all' ? 'active' : '' }}" href="/dashboard?scope=all"><span>Community Feed</span><span>{{ $allCount }}</span></a>
        @endif
        @if(\App\Support\Portal::can($user, 'report_fault'))
          <a class="sidebar-link" href="/report">+ Report New Fault</a>
        @endif
      </nav>
    </div>
  </aside>
  <div class="portal-main stack-lg">
    <div class="page-header">
      <h1 class="page-title">Hello, {{ $user['name'] }}</h1>
      @if(\App\Support\Portal::can($user, 'report_fault'))
        <a href="/report" class="btn btn-primary">+ Report New Fault</a>
      @endif
    </div>
    <div class="flex-wrap-gap">
      <a class="kpi-card" href="/dashboard?scope={{ $scope }}&status=Pending">Pending</a>
      <a class="kpi-card" href="/dashboard?scope={{ $scope }}&status=In Progress">In Progress</a>
      <a class="kpi-card" href="/dashboard?scope={{ $scope }}&status=Resolved">Resolved</a>
    </div>
    @forelse($reports as $r)
      @php $own = strtolower($r['reported_by_email'] ?? '') === strtolower($user['email']); @endphp
      <div class="report-row">
        <div>
          <a href="/track?id={{ urlencode($r['id']) }}" class="font-bold">{{ $r['title'] }}</a>
          <div class="text-xs text-muted">{{ $r['id'] }} · {{ $r['location'] }} · {{ \App\Support\Portal::slaStatus($r)['label'] }}</div>
        </div>
        <div class="flex-wrap-gap">
          @if(\App\Support\Portal::can($user, 'upvote_reports') && !$own)
            <form method="POST" action="/dashboard?scope={{ $scope }}">
              @csrf
              <input type="hidden" name="action" value="toggle_upvote">
              <input type="hidden" name="report_id" value="{{ $r['id'] }}">
              <button class="btn btn-sm {{ in_array($r['id'], $upvoted, true) ? 'btn-primary' : 'btn-outline' }}" type="submit">Me Too ({{ (int) $r['upvotes'] }})</button>
            </form>
          @endif
          <span class="badge">{{ $r['status'] }}</span>
        </div>
      </div>
    @empty
      <div class="card-muted">No fault reports match this view.</div>
    @endforelse
  </div>
</div>
@endsection
