@extends('layouts.admin')
@section('title', 'My account')
@section('content')
<div class="page-head"><h1>My account</h1></div>
@if ($user->must_change_password)
  <p class="note" style="max-width:640px"><b>Step 1 of 2:</b> replace the default password. Use at least 10 characters with capital and small letters and a number. Next you will turn on 2-step login.</p>
@endif
<form method="post" action="{{ route('admin.account.save') }}" class="card form" style="max-width:640px">
  @csrf
  <div class="form-row">
    <div><label for="name">Name</label><input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}"></div>
    <div><label for="email">Login email</label><input id="email" name="email" type="email" required value="{{ old('email', $user->email) }}"></div>
  </div>
  <div><label for="current_password">Current password (required to save)</label><input id="current_password" name="current_password" type="password" required></div>
  <div class="form-row">
    <div><label for="password">New password</label><input id="password" name="password" type="password" minlength="10"><div class="hint">10+ characters, with capital and small letters and a number.</div></div>
    <div><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password"></div>
  </div>
  <button class="btn btn-dark" type="submit">Save</button>
</form>
@endsection
