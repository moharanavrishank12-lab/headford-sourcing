@extends('layouts.site')
@section('title', 'Log in')
@section('content')
<div class="narrow" style="max-width:460px">
  <div class="page-head"><h1>Log in</h1></div>
  <form method="post" action="{{ route('login') }}" class="card form">
    @csrf
    <div><label for="email">Email</label><input id="email" name="email" type="email" required autofocus value="{{ old('email') }}"></div>
    <div><label for="password">Password</label><input id="password" name="password" type="password" required></div>
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
      <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
      <a class="small" href="{{ route('password.request') }}">Forgot password?</a>
    </div>
    @include('partials.captcha')
    <button class="btn btn-dark" type="submit">Log in</button>
    <p class="small" style="margin:0">New brand? <a href="{{ route('register') }}">Create a buyer account</a> · Indian manufacturer? <a href="{{ route('vendor.register') }}">Register your factory</a></p>
  </form>
</div>
@endsection
