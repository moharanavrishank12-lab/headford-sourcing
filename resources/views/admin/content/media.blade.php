@extends('layouts.admin')
@section('title', 'Images')
@section('content')
<div class="page-head"><div><h1>Images</h1><p class="muted" style="margin:6px 0 0">Upload once, use anywhere: logo, hero picture, blog covers, pictures inside posts. Every image is cleaned (hidden location and camera data removed) and resized to at most 2000px.</p></div></div>
<form method="post" action="{{ route('admin.media.upload') }}" enctype="multipart/form-data" class="card form" style="max-width:920px;margin-bottom:20px">
  @csrf
  <div class="form-row">
    <div><label for="files">Pictures (JPG, PNG or WebP, up to 8 MB each, 20 at a time)</label><input id="files" name="files[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required></div>
    <div><label for="alt">Short description (helps Google and blind visitors)</label><input id="alt" name="alt" type="text" maxlength="200" placeholder="e.g. Leather wallets at our Agra factory"></div>
  </div>
  @error('files')<span class="error-text">{{ $message }}</span>@enderror @error('files.*')<span class="error-text">{{ $message }}</span>@enderror @error('media')<span class="error-text">{{ $message }}</span>@enderror
  <div><button class="btn btn-primary" type="submit">Upload</button></div>
</form>
<div class="media-grid">
  @forelse ($media as $m)
    <div class="card media-item">
      <a href="{{ $m->url() }}" target="_blank" rel="noopener"><img src="{{ $m->url() }}" alt="{{ $m->alt }}" loading="lazy"></a>
      <span class="small"><b>{{ \Illuminate\Support\Str::limit($m->original_name, 34) }}</b><br><span class="muted">{{ $m->width }}x{{ $m->height }} &middot; {{ number_format($m->size / 1024) }} KB</span></span>
      <input type="text" readonly value="/uploads/{{ $m->path }}" class="copy-src" title="Address for use inside a post">
      <form method="post" action="{{ route('admin.media.update', $m) }}" class="form" style="gap:6px">@csrf<input name="alt" type="text" maxlength="200" value="{{ $m->alt }}" placeholder="Description"><button class="btn btn-ghost btn-sm" type="submit">Save description</button></form>
      <form method="post" action="{{ route('admin.media.delete', $m) }}" data-confirm="Delete this image?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
    </div>
  @empty
    <p class="muted">No images yet.</p>
  @endforelse
</div>
{{ $media->links('partials.pager') }}
@endsection
