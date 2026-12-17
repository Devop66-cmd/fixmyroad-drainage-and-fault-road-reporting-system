@extends('layouts.app')
@section('content')
<div class="container-narrow"><div class="card stack-md">
  <h1 class="page-title" style="font-size:20px;">{{ session('lang') === 'lg' ? 'Yingira mu FixMyRoad' : 'Sign In to FixMyRoad' }}</h1>
  <p class="page-subtitle">Kansanga Road and Drainage Fault Reporting Portal</p>
  <form method="POST" action="/login" class="stack-sm">
    @csrf
    <label class="form-label">Email</label>
    <input name="email" type="email" required class="form-control" value="{{ old('email') }}">
    <label class="form-label">Password</label>
    <input name="password" type="password" required class="form-control">
    <button class="btn btn-primary" type="submit">Sign In</button>
  </form>
  <a href="/forgot" class="text-primary">Forgot password?</a>
  <p class="text-xs">New resident? <a href="/register" class="text-primary font-bold">Create Citizen Account</a></p>
</div></div>
@endsection
