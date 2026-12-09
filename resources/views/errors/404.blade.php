@extends('layouts.site')
@section('title', 'Page not found')
@section('robots', 'noindex,follow')
@section('content')
<div class="narrow" style="padding:48px 0 64px;text-align:center">
  <span class="eyebrow">404</span>
  <h1>We could not find that page</h1>
  <p class="muted">It may have moved. These are the pages most people look for:</p>
  <div class="btn-row" style="justify-content:center">
    <a class="btn btn-primary" href="{{ route('register') }}">{{ cms('home.hero_cta1') }}</a>
    <a class="btn btn-ghost" href="{{ route('calculator') }}">Landed cost calculator</a>
    <a class="btn btn-ghost" href="{{ route('blog') }}">Guides</a>
  </div>
</div>
@endsection
