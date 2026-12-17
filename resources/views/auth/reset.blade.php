@extends('layouts.app')
@section('content')
<div class="container-narrow"><div class="card stack-md">
  <h1 class="page-title" style="font-size:20px;">Choose a new password</h1>
  <form method="POST" action="/reset" class="stack-sm">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label class="form-label">New password</label>
    <input name="password" type="password" minlength="6" required class="form-control">
    <button class="btn btn-primary" type="submit">Update password</button>
  </form>
</div></div>
@endsection
