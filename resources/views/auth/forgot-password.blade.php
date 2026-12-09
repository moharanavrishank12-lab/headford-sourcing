@extends('layouts.site')
@section('title', 'Forgot password')
@section('content')
<div class="narrow" style="max-width:460px">
  <div class="page-head"><div><h1>Forgot password?</h1><p class="muted" style="margin:6px 0 0">Enter your login email. We will send a link to set a new password.</p></div></div>
  <form method="post" action="{{ route('password.email') }}" class="card form">
    @csrf
    <div><label for="email">Email</label><input id="email" name="email" type="email" required autofocus value="{{ old('email') }}"></div>
    @include('partials.captcha')
    <button class="btn btn-dark" type="submit">Send reset link</button>
    <p class="small" style="margin:0"><a href="{{ route('login') }}">Back to log in</a></p>
  </form>
</div>
@endsection
