@extends('layouts.admin')
@section('title', 'Updates')
@section('content')
<div class="page-head"><div><h1>Updates</h1><p class="muted" style="margin:6px 0 0">After a new version of the website is sent from GitHub to the server, press the button once. It applies database changes and clears old caches. Safe to press any time.</p></div></div>
<div class="card" style="max-width:720px">
  @if ($pending)
    <p><span class="badge badge-orange">{{ count($pending) }} database change(s) waiting</span></p>
    <ul class="small">@foreach ($pending as $m)<li>{{ $m }}</li>@endforeach</ul>
  @else
    <p><span class="badge badge-ok">Database is up to date</span></p>
  @endif
  <form method="post" action="{{ route('admin.maintenance.update') }}" data-confirm="Apply updates now?">@csrf<button class="btn btn-primary" type="submit">Apply updates</button></form>
  <p class="small muted" style="margin-top:14px">PHP {{ $php }} &middot; Laravel {{ $laravel }} &middot; {{ $db }}</p>
</div>
@endsection
