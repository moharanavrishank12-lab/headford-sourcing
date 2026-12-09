@extends('layouts.admin')
@section('title', 'Logo & colors')
@section('content')
<div class="page-head"><div><h1>Logo & colors</h1><p class="muted" style="margin:6px 0 0">Text always stays dark black for easy reading. Pick light (pastel) colors for buttons and bands so the text stays readable.</p></div></div>
<form method="post" action="{{ route('admin.appearance.save') }}" class="card form" style="max-width:720px">
  @csrf
  <div><label for="logo">Logo</label>@include('admin.content.image-picker', ['name' => 'logo', 'value' => old('logo', $logo), 'media' => $media])<span class="hint">Best: a PNG with a see-through background, about 400x100. "None" shows the built-in mark and the site name.</span></div>
  @foreach ($colors as $k => $c)
    <div class="color-row">
      <input type="color" value="{{ $c['value'] }}" data-color-for="{{ $k }}" aria-label="{{ $c['label'] }} picker">
      <div style="flex:1"><label for="{{ $k }}">{{ $c['label'] }}</label><input id="{{ $k }}" name="{{ $k }}" type="text" required pattern="#[0-9a-fA-F]{6}" value="{{ old($k, $c['value']) }}"><span class="hint">Original: {{ $c['default'] }}</span>@error($k)<span class="error-text">{{ $message }}</span>@enderror</div>
    </div>
  @endforeach
  <div class="btn-row"><button class="btn btn-primary" type="submit">Save</button><button class="btn btn-ghost" type="submit" name="reset" value="1" formnovalidate>Back to original colors</button></div>
</form>
@endsection
