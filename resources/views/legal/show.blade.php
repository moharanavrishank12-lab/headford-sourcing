@extends('layouts.site')
@section('title', $title)
@section('description', $title . ' for ' . \App\Models\Setting::get('site_name') . ', the sourcing service of HeadFord Interactive for US brands working with verified Indian factories.')
@section('content')
<div class="container legal">
  <div class="page-head"><div><h1>{{ $title }}</h1>@if ($version)<p class="muted" style="margin:6px 0 0">Version {{ $version }}</p>@endif</div></div>
  <div class="prose">{{ cms_md($key) }}</div>
</div>
@endsection
