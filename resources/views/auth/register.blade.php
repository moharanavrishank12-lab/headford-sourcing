@extends('layouts.site')
@section('title', cms('seo.register.title'))
@section('description', cms('seo.register.description'))
@section('content')
<div class="narrow" style="max-width:660px">
  <div class="page-head"><div><span class="eyebrow">For brands</span><h1>{{ cms('register.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('register.intro') }}</p></div></div>
  <form method="post" action="{{ route('register') }}" class="card form">
    @csrf
    <div class="form-row">
      <div><label for="name">Your name</label><input id="name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}"></div>
      <div><label for="company">Brand or company</label><input id="company" name="company" type="text" required autocomplete="organization" value="{{ old('company') }}"></div>
    </div>
    <div class="form-row">
      <div><label for="email">Work email</label><input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}"></div>
      <div><label for="website">Store website</label><input id="website" name="website" type="url" placeholder="https://" value="{{ old('website') }}"></div>
    </div>
    <div class="form-row-3">
      <div><label for="country">Country</label><input id="country" name="country" type="text" required value="{{ old('country', 'United States') }}"></div>
      <div><label for="state">State</label><input id="state" name="state" type="text" value="{{ old('state') }}"></div>
      <div><label for="phone">Phone (optional)</label><input id="phone" name="phone" type="tel" autocomplete="tel" value="{{ old('phone') }}"></div>
    </div>
    <div class="form-row">
      <div><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><div class="hint">8+ characters with letters and numbers.</div></div>
      <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
    </div>
    <label class="check check-terms"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> I agree to the <a href="{{ route('legal', 'terms') }}" target="_blank">Buyer terms</a> and <a href="{{ route('legal', 'privacy') }}" target="_blank">Privacy policy</a>.</label>
    @include('partials.honeypot')
    @include('partials.captcha')
    <button class="btn btn-primary" type="submit">Create account</button>
    <p class="small" style="margin:0">Already have an account? <a href="{{ route('login') }}">Log in</a> · Indian manufacturer? <a href="{{ route('vendor.register') }}">Register your factory</a></p>
  </form>
</div>
@endsection
