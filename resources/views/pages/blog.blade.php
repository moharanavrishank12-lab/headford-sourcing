@extends('layouts.site')
@section('title', cms('seo.blog.title'))
@section('description', cms('seo.blog.description'))
@section('content')
<div class="container" style="padding-bottom:48px">
  <div class="page-head"><div><span class="eyebrow">{{ cms('blog.eyebrow') }}</span><h1>{{ cms('blog.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('blog.intro') }}</p></div></div>
  @if ($posts->isEmpty())
    <div class="empty"><h3>New guides are on the way</h3><p class="muted">Meanwhile, try the landed cost calculator.</p><a class="btn btn-primary" href="{{ route('calculator') }}">Open the calculator</a></div>
  @else
    <div class="grid grid-3">
      @foreach ($posts as $p)
        <a class="card card-link post-card" href="{{ $p->url() }}">
          @if ($p->coverUrl())<img src="{{ $p->coverUrl() }}" alt="" loading="lazy">@endif
          <span class="small muted">{{ $p->published_at->format('M j, Y') }}</span>
          <h3>{{ $p->title }}</h3>
          @if ($p->excerpt)<p class="muted small">{{ $p->excerpt }}</p>@endif
        </a>
      @endforeach
    </div>
    {{ $posts->links('partials.pager') }}
  @endif
</div>
@endsection
