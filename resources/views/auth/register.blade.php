@extends('layouts.app')
@section('content')
<div class="container-narrow"><div class="card stack-md">
  <h1 class="page-title" style="font-size:20px;">Register</h1>
  <form method="POST" action="/register" class="stack-sm">
    @csrf
    <label class="form-label">Full name</label><input name="name" required class="form-control" value="{{ old('name') }}">
    <label class="form-label">Email</label><input name="email" type="email" required class="form-control" value="{{ old('email') }}">
    <label class="form-label">Password</label><input name="password" type="password" minlength="6" required class="form-control">
    <label class="form-label">Phone</label><input name="phone" class="form-control">
    <label class="form-label">Street in Kansanga</label><input name="street_address" class="form-control">
    <button class="btn btn-primary" type="submit">Create account</button>
  </form>
  <a href="/login" class="text-primary font-bold">Sign In</a>
</div></div>
@endsection
