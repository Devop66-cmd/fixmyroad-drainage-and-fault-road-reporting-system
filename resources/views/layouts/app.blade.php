<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $title ?? 'FixMyRoad' }}</title>
  <link rel="icon" href="{{ asset('assets/logo.jpg') }}" type="image/jpeg">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
@php
  $authUser = auth()->user();
  $lang = session('lang', 'en');
  $luganda = ($portalSettings['luganda_enabled'] ?? '0') === '1';
@endphp
<header class="site-header">
  <div class="header-inner">
    <a href="/" class="brand-logo">
      <img src="{{ asset('assets/logo.jpg') }}" alt="" class="brand-mark" width="42" height="42">
      <div>
        <div class="brand-title">FixMyRoad</div>
        <div class="brand-sub">Kansanga Pilot Portal</div>
      </div>
    </a>
    <nav class="main-nav">
      <a href="/" class="nav-link">Home</a>
      @if($authUser)
        <a href="{{ \App\Support\Portal::home($authUser->role) }}" class="nav-link">{{ $authUser->role === 'Page Moderator' ? 'Moderation' : ($authUser->role === 'Field Officer' ? 'Work Orders' : 'My Desk') }}</a>
        @if(\App\Support\Portal::can($authUser->toArray(), 'report_fault'))
          <a href="/report" class="nav-link">Report Fault</a>
        @endif
        <a href="/map" class="nav-link">Live Map</a>
      @endif
      <a href="/public-data" class="nav-link">Public Data</a>
    </nav>
    <div class="header-actions">
      @if($authUser)
        <a href="/profile" class="user-chip">{{ $authUser->name }} · {{ $authUser->role }}</a>
        <form method="POST" action="/logout" style="display:inline;">@csrf<button class="btn btn-dark" type="submit">Sign Out</button></form>
      @else
        <a href="/login" class="btn btn-outline">Sign In</a>
        <a href="/register" class="btn btn-primary">Register</a>
      @endif
      @if($luganda)
        <a href="?lang={{ $lang === 'lg' ? 'en' : 'lg' }}" class="btn btn-outline btn-sm">{{ $lang === 'lg' ? 'English' : 'Luganda' }}</a>
      @endif
    </div>
  </div>
</header>
<main class="main-content">
  @if(session('status'))
    <div class="container" style="padding-bottom:0;"><div role="alert" class="alert alert-success">{{ session('status') }}</div></div>
  @endif
  @if(session('error'))
    <div class="container" style="padding-bottom:0;"><div role="alert" class="alert alert-error">{{ session('error') }}</div></div>
  @endif
  @yield('content')
</main>
<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <div style="display:flex;align-items:center;gap:10px;">
        <img src="{{ asset('assets/logo.jpg') }}" alt="" width="36" height="36" class="brand-mark">
        <strong style="color:#fff;">FixMyRoad · Kansanga Pilot</strong>
      </div>
      <p style="color:#d4d4d4;">Road and drainage fault reporting for Kansanga, Makindye Division, Kampala. Laravel and MySQL.</p>
    </div>
    <div>
      <div class="footer-title">Works Hotline</div>
      <div>Toll-Free: <strong style="color:#4ade80;">{{ $portalSettings['support_toll_free'] ?? '' }}</strong></div>
      <div>{{ $portalSettings['support_city_line'] ?? '' }}</div>
    </div>
    <div>
      <div class="footer-title">Portal</div>
      <div class="footer-links">
        <a href="/public-data">Public Transparency</a>
        @if($authUser)
          <a href="/map">Live Kansanga Map</a>
        @endif
        @if(!$authUser || \App\Support\Portal::can($authUser->toArray(), 'report_fault'))
          <a href="/report">Report a Fault</a>
        @endif
      </div>
    </div>
  </div>
</footer>
<div class="page-loader" aria-hidden="true"></div>
<div class="action-toasts" id="actionToasts" aria-live="polite"></div>
<script src="{{ asset('js/app.js') }}"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@stack('scripts')
</body>
</html>
