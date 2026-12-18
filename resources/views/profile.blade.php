@extends('layouts.app')
@section('content')
<div class="container-medium stack-lg">
  <h1 class="page-title">{{ $user['name'] }}</h1>
  <p class="page-subtitle">{{ $user['email'] }} · {{ $user['role'] }}</p>
  @if(\App\Support\Portal::can($user, 'view_own_reports'))
    <div class="hero-card"><div class="hero-eyebrow">Kansanga Community Hero Standing</div><div style="font-size:24px;font-weight:800;">{{ $hero['tier'] }} · {{ $hero['points'] }} pts</div></div>
  @endif
  <form method="POST" action="/profile" class="card stack-sm">
    @csrf
    <input type="hidden" name="action" value="update_profile">
    <label class="form-label">Full name</label><input name="name" value="{{ $user['name'] }}" class="form-control">
    <label class="form-label">Phone</label><input name="phone" value="{{ $user['phone'] }}" class="form-control">
    <label class="form-label">Division</label><input name="division" value="{{ $user['division'] }}" class="form-control">
    <label class="form-label">Street</label><input name="street_address" value="{{ $user['street_address'] }}" class="form-control">
    <button class="btn btn-primary" type="submit">Save profile</button>
  </form>
  <form method="POST" action="/profile" class="card stack-sm">
    @csrf
    <input type="hidden" name="action" value="change_password">
    <input name="current_password" type="password" required class="form-control" placeholder="Current password">
    <input name="new_password" type="password" required class="form-control" placeholder="New password">
    <input name="confirm_password" type="password" required class="form-control" placeholder="Confirm password">
    <button class="btn btn-dark" type="submit">Change password</button>
  </form>
</div>
@endsection
