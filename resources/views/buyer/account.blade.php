@extends('layouts.site')
@section('title', 'Account')
@section('content')
<div class="narrow" style="max-width:660px">
  <div class="page-head"><h1>Account</h1></div>
  <form method="post" action="{{ route('account.update') }}" class="card form">
    @csrf
    <div class="form-row">
      <div><label for="name">Name</label><input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}"></div>
      <div><label for="company">Brand or company</label><input id="company" name="company" type="text" required value="{{ old('company', $user->company) }}"></div>
    </div>
    <div class="form-row">
      <div><label for="website">Store website</label><input id="website" name="website" type="url" value="{{ old('website', $user->website) }}"></div>
      <div><label for="phone">Phone</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}"></div>
    </div>
    <div class="form-row">
      <div><label for="country">Country</label><input id="country" name="country" type="text" required value="{{ old('country', $user->country) }}"></div>
      <div><label for="state">State</label><input id="state" name="state" type="text" value="{{ old('state', $user->state) }}"></div>
    </div>
    <h3 style="margin-top:8px">Change password</h3>
    <div><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
    <div class="form-row">
      <div><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password"></div>
      <div><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
    </div>
    <button class="btn btn-dark" type="submit">Save</button>
  </form>
</div>
@endsection
