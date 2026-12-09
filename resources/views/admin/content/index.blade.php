@extends('layouts.admin')
@section('title', 'Page texts')
@section('content')
<div class="page-head"><div><h1>Page texts</h1><p class="muted" style="margin:6px 0 0">Every word on the website. Pick a page, change the text, press Save. Each save keeps the old version, so you can always go back.</p></div></div>
<div class="grid grid-3">
  @foreach ($groups as $key => $g)
    <a class="card card-link" href="{{ route('admin.content.edit', $key) }}">
      <h3>{{ $g['label'] }}</h3>
      <p class="small muted" style="margin:0">{{ $g['count'] }} texts @if ($g['edited']) &middot; <span class="badge badge-orange">{{ $g['edited'] }} changed</span>@endif</p>
    </a>
  @endforeach
</div>
<div class="grid grid-3" style="margin-top:20px">
  <a class="card card-link" href="{{ route('admin.posts') }}"><h3>Blog posts & extra pages</h3><p class="small muted" style="margin:0">Write guides, add new pages (e.g. About us), set search titles.</p></a>
  <a class="card card-link" href="{{ route('admin.faqs') }}"><h3>FAQs</h3><p class="small muted" style="margin:0">Questions and answers on the home, How it works and factory sign-up pages.</p></a>
  <a class="card card-link" href="{{ route('admin.menus') }}"><h3>Menus</h3><p class="small muted" style="margin:0">Links in the top menu and the footer.</p></a>
  <a class="card card-link" href="{{ route('admin.media') }}"><h3>Images</h3><p class="small muted" style="margin:0">Upload pictures once, then use them anywhere.</p></a>
  <a class="card card-link" href="{{ route('admin.appearance') }}"><h3>Logo & colors</h3><p class="small muted" style="margin:0">Your logo and the four brand colors.</p></a>
  <a class="card card-link" href="{{ route('admin.settings') }}"><h3>Prices, fees & contact numbers</h3><p class="small muted" style="margin:0">Fees, tariffs, minimum order, WhatsApp number (in Rates & settings).</p></a>
</div>
@endsection
