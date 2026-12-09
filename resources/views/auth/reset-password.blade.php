@extends('layouts.site')
@section('title', 'Set a new password')
@section('content')
<div class="narrow" style="max-width:460px">
  <div class="page-head"><h1>Set a new password</h1></div>
  <form method="post" action="{{ route('password.update') }}" class="card form">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div><label for="email">Email</label><input id="email" name="email" type="email" required value="{{ old('email', $email) }}"></div>
    <div><label for="password">New password</label><input id="password" name="password" type="password" required minlength="10"><div class="hint">At least 10 characters, with letters and numbers.</div></div>
    <div><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" required></div>
    <button class="btn btn-dark" type="submit">Save new password</button>
  </form>
</div>
@endsection
