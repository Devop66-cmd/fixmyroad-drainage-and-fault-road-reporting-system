@extends('layouts.app')
@section('content')
<div class="container-narrow"><div class="card stack-md">
  <h1 class="page-title" style="font-size:20px;">Reset password</h1>
  <p class="page-subtitle">A demo reset link is shown here because email is queued, not sent.</p>
  @if(session('reset_url'))
    <p>Demo reset link: <a class="text-primary font-bold" href="{{ session('reset_url') }}">{{ session('reset_url') }}</a></p>
  @endif
  <form method="POST" action="/forgot" class="stack-sm">
    @csrf
    <label class="form-label">Email</label>
    <input name="email" type="email" required class="form-control">
    <button class="btn btn-primary" type="submit">Create reset link</button>
  </form>
</div></div>
@endsection
