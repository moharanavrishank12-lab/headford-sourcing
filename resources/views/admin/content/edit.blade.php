@extends('layouts.admin')
@section('title', $label)
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.content') }}">&larr; All page texts</a><h1>{{ $label }}</h1></div></div>
<p class="note small" style="max-width:920px"><b>Tip:</b> these words fill in by themselves and stay correct when you change Rates & settings:
  @foreach ($placeholders as $ph)<code>{{ $ph }}</code>@if (! $loop->last), @endif @endforeach.
  Leave a text empty to hide it (where that makes sense). Formatted texts use simple marks: <code>## Heading</code>, <code>**bold**</code>, <code>- list item</code>, <code>[link text](/page)</code>.</p>

<form method="post" action="{{ route('admin.content.update', $group) }}" class="card form" style="max-width:920px" id="content-form">
  @csrf
  @foreach ($fields as $key => $f)
    @php $name = str_replace('.', '__', $key); $val = old($name, $f['value']); @endphp
    <div class="cms-field">
      <div class="cms-field-head">
        <label for="{{ $name }}">{{ $f['label'] }}</label>
        <span class="small">
          @if ($f['custom'])<span class="badge badge-orange">Changed</span> <button class="linkish" type="submit" form="reset-{{ $name }}">Back to original</button> &middot;@endif
          <a href="{{ route('admin.content.history', $key) }}">History</a>
        </span>
      </div>
      @if ($f['type'] === 'text')
        <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ $val }}" maxlength="{{ str_starts_with($key, 'seo.') && str_ends_with($key, '.title') ? 70 : 300 }}">
      @elseif ($f['type'] === 'image')
        @include('admin.content.image-picker', ['name' => $name, 'value' => $val, 'media' => $media])
      @elseif ($f['type'] === 'markdown')
        <textarea id="{{ $name }}" name="{{ $name }}" class="md-input" style="min-height:420px;font-family:ui-monospace,Consolas,monospace;font-size:14px">{{ $val }}</textarea>
        <div class="btn-row" style="margin-top:6px"><button class="btn btn-ghost btn-sm" type="button" data-md-preview="{{ $name }}">Preview</button></div>
        <div class="prose md-preview" id="preview-{{ $name }}" hidden></div>
      @else
        <textarea id="{{ $name }}" name="{{ $name }}" style="min-height:{{ $f['type'] === 'lines' ? 160 : 90 }}px">{{ $val }}</textarea>
        @if ($f['type'] === 'lines')<span class="hint">One item per line.</span>@endif
      @endif
      @if (str_starts_with($key, 'seo.') && str_ends_with($key, '.description'))<span class="hint">Shown in Google under the page title. About 150 characters. Empty = the default description.</span>@endif
      @error($name)<span class="error-text">{{ $message }}</span>@enderror
    </div>
  @endforeach
  <div class="cms-save"><button class="btn btn-primary" type="submit">Save changes</button> <span class="small muted">Changes show on the website right away.</span></div>
</form>
@foreach ($fields as $key => $f)
  @if ($f['custom'])<form method="post" action="{{ route('admin.content.reset', $key) }}" id="reset-{{ str_replace('.', '__', $key) }}" data-confirm="Put back the original text for: {{ $f['label'] }}?">@csrf</form>@endif
@endforeach
@endsection
