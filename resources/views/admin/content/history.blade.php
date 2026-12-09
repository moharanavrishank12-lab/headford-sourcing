@extends('layouts.admin')
@section('title', 'History')
@section('content')
<div class="page-head"><div>@if ($group)<a class="small" href="{{ route('admin.content.edit', $group) }}">&larr; Back</a>@endif<h1>History: {{ $field['label'] }}</h1><p class="muted" style="margin:6px 0 0">The last 30 versions that were replaced. "Use this version" puts it back on the website (the current text is kept here too).</p></div></div>
<div class="card" style="max-width:920px;margin-bottom:16px"><h3>Now on the website</h3><pre class="cms-pre">{{ \Illuminate\Support\Str::limit($current, 3000) }}</pre></div>
@forelse ($revisions as $r)
  <div class="card" style="max-width:920px;margin-bottom:12px">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">
      <span class="small muted">Replaced {{ $r->created_at->format('d M Y, h:i A') }} UTC{{ $r->user ? ' by ' . $r->user->name : '' }}</span>
      <form method="post" action="{{ route('admin.content.restore', $r) }}" data-confirm="Put this version back on the website?">@csrf<button class="btn btn-dark btn-sm" type="submit">Use this version</button></form>
    </div>
    <pre class="cms-pre">{{ \Illuminate\Support\Str::limit($r->value, 3000) }}</pre>
  </div>
@empty
  <p class="muted">No earlier versions yet.</p>
@endforelse
@endsection
