@extends('layouts.site')
@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: ($post->excerpt ?: cms('seo.default_description')))
@if ($post->coverUrl())
@section('og_image', $post->coverUrl())
@endif
@if ($preview)
@section('robots', 'noindex,nofollow')
@endif
@if ($post->type === 'post')
@section('og_type', 'article')
@endif
@php
  if ($post->type === 'post') {
      \App\Support\Seo::add(array_filter([
          '@type' => 'BlogPosting',
          'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
          'description' => $post->meta_description ?: $post->excerpt,
          'image' => $post->coverUrl() ?: \App\Support\Seo::shareImage(),
          'datePublished' => $post->published_at?->toAtomString(),
          'dateModified' => $post->updated_at->toAtomString(),
          'mainEntityOfPage' => $post->url(),
          'author' => ['@id' => url('/') . '#organization'],
          'publisher' => ['@id' => url('/') . '#organization'],
          'inLanguage' => 'en-US',
      ]));
  }
@endphp
@section('content')
<article class="container legal" style="padding-bottom:48px">
  @if ($preview)
    <div class="note small"><b>Preview, only you can see this.</b> It is a {{ $post->status === 'draft' ? 'draft' : 'scheduled post (goes live ' . $post->published_at?->format('M j, Y g:i A') . ' UTC)' }}. <a href="{{ route('admin.posts.edit', $post) }}">Edit</a></div>
  @endif
  <div class="page-head"><div>
    @if ($post->type === 'post')<a class="eyebrow" href="{{ route('blog') }}" style="text-decoration:none">{{ cms('blog.eyebrow') }}</a>@endif
    <h1>{{ $post->title }}</h1>
    @if ($post->type === 'post' && $post->published_at)<p class="muted" style="margin:6px 0 0">{{ $post->published_at->format('F j, Y') }}</p>@endif
  </div></div>
  @if ($post->coverUrl())<img class="post-cover" src="{{ $post->coverUrl() }}" alt="">@endif
  <div class="prose">{{ \App\Support\Cms::markdown($post->body) }}</div>
  @if ($post->type === 'post')
    <div class="band-dark" style="margin-top:32px"><div><h2>{{ cms('home.calc_title') }}</h2><p>{{ cms('home.calc_text') }}</p></div><div><a class="btn btn-primary" href="{{ route('register') }}">{{ cms('home.hero_cta1') }}</a></div></div>
  @endif
  @if ($more->isNotEmpty())
    <h2 style="margin-top:36px">More guides</h2>
    <div class="grid grid-3">@foreach ($more as $m)<a class="card card-link" href="{{ $m->url() }}"><h3>{{ $m->title }}</h3>@if ($m->excerpt)<p class="muted small">{{ $m->excerpt }}</p>@endif</a>@endforeach</div>
  @endif
</article>
@endsection
