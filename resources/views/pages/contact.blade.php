@extends('layouts.site')
@section('title', cms('seo.contact.title'))
@section('description', cms('seo.contact.description'))
@section('content')
<div class="narrow">
  <div class="page-head"><div><span class="eyebrow">{{ cms('contact.eyebrow') }}</span><h1>{{ cms('contact.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('contact.intro') }}</p></div></div>
  <form method="post" action="{{ route('contact.store') }}" class="card form">
    @csrf
    <div class="form-row">
      <div><label for="name">Your name</label><input id="name" name="name" type="text" required value="{{ old('name') }}"></div>
      <div><label for="company">Brand or company</label><input id="company" name="company" type="text" value="{{ old('company') }}"></div>
    </div>
    <div class="form-row">
      <div><label for="email">Work email</label><input id="email" name="email" type="email" required value="{{ old('email') }}"></div>
      <div><label for="phone">Phone (optional)</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}"></div>
    </div>
    <div><label for="message">What would you like to make?</label><textarea id="message" name="message" required>{{ old('message') }}</textarea></div>
    @include('partials.honeypot')
    @include('partials.captcha')
    <button class="btn btn-primary" type="submit">Send message</button>
  </form>
  <p class="small muted" style="margin-top:14px">{{ cms('contact.address') }}</p>
</div>
@endsection
