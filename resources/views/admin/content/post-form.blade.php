@extends('layouts.admin')
@php $isPage = $post->type === 'page'; @endphp
@section('title', $post->exists ? 'Edit: ' . $post->title : ($isPage ? 'New page' : 'New post'))
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.posts', ['type' => $post->type]) }}">&larr; {{ $isPage ? 'Extra pages' : 'Blog posts' }}</a><h1>{{ $post->exists ? $post->title : ($isPage ? 'New page' : 'New post') }}</h1></div>
  @if ($post->exists)<div class="btn-row"><a class="btn btn-ghost btn-sm" href="{{ $post->url() }}" target="_blank" rel="noopener">{{ $post->isLive() ? 'View on website' : 'Preview' }}</a></div>@endif
</div>
<form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" class="card form" style="max-width:920px">
  @csrf <input type="hidden" name="type" value="{{ $post->type }}">
  <div><label for="title">Title</label><input id="title" name="title" type="text" required maxlength="160" value="{{ old('title', $post->title) }}">@error('title')<span class="error-text">{{ $message }}</span>@enderror</div>
  <div><label for="slug">Web address</label><div class="slug-row"><span class="small muted">{{ url($isPage ? '/pages' : '/blog') }}/</span><input id="slug" name="slug" type="text" maxlength="160" value="{{ old('slug', $post->slug) }}" placeholder="made from the title if empty"></div>
    <span class="hint">Small letters, numbers and dashes. Changing it after publishing breaks old links.</span>@error('slug')<span class="error-text">{{ $message }}</span>@enderror</div>
  @if (! $isPage)<div><label for="excerpt">Short summary (shown in the list of guides)</label><textarea id="excerpt" name="excerpt" maxlength="400" style="min-height:70px">{{ old('excerpt', $post->excerpt) }}</textarea></div>@endif
  <div><label for="body">Text</label>
    <textarea id="body" name="body" class="md-input" style="min-height:460px;font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ old('body', $post->body) }}</textarea>
    <span class="hint"><code>## Heading</code> &middot; <code>**bold**</code> &middot; <code>- list item</code> &middot; <code>[link text](/landed-cost-calculator)</code> &middot; picture: <code>![description](/uploads/media/....jpg)</code> (copy the address from Images).</span>
    <div class="btn-row" style="margin-top:6px"><button class="btn btn-ghost btn-sm" type="button" data-md-preview="body">Preview</button></div>
    <div class="prose md-preview" id="preview-body" hidden></div>
    @error('body')<span class="error-text">{{ $message }}</span>@enderror
  </div>
  <div><label for="cover_image">Cover picture</label>@include('admin.content.image-picker', ['name' => 'cover_image', 'value' => old('cover_image', $post->cover_image), 'media' => $media])</div>
  <div class="form-row">
    <div><label for="meta_title">Google title (optional, up to 70)</label><input id="meta_title" name="meta_title" type="text" maxlength="70" value="{{ old('meta_title', $post->meta_title) }}"></div>
    <div><label for="meta_description">Google description (optional, up to 170)</label><input id="meta_description" name="meta_description" type="text" maxlength="170" value="{{ old('meta_description', $post->meta_description) }}"></div>
  </div>
  <div class="form-row">
    <div><label for="status">Status</label><select id="status" name="status"><option value="draft" @selected(old('status', $post->status) === 'draft')>Draft (hidden)</option><option value="published" @selected(old('status', $post->status) === 'published')>Published</option></select></div>
    <div><label for="published_at">Publish date and time (UTC, optional)</label><input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"><span class="hint">A future time = scheduled: it goes live by itself then.</span></div>
  </div>
  <div class="btn-row"><button class="btn btn-primary" type="submit">Save</button></div>
</form>
@if ($post->exists)
  <form method="post" action="{{ route('admin.posts.delete', $post) }}" style="margin-top:16px" data-confirm="Delete '{{ $post->title }}' for good?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
@endif
@endsection
