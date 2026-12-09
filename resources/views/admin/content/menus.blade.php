@extends('layouts.admin')
@section('title', 'Menus')
@section('content')
<div class="page-head"><div><h1>Menus</h1><p class="muted" style="margin:6px 0 0">Links in the top menu and the two footer columns. Use a site address like <code>/blog</code> or <code>/pages/about-us</code>, or a full link starting with <code>https://</code>. Lower "Order" numbers show first.</p></div></div>
@foreach (\App\Models\MenuLink::LOCATIONS as $loc => $locLabel)
  <h2 style="margin-top:20px">{{ $locLabel }}</h2>
  @if (($links[$loc] ?? collect())->isEmpty())<p class="small muted">Showing the built-in links until you add your own here.</p>@endif
  <div class="grid" style="max-width:920px">
    @foreach ($links[$loc] ?? [] as $l)
      <form method="post" action="{{ route('admin.menus.update', $l) }}" class="card form menu-row">
        @csrf <input type="hidden" name="location" value="{{ $loc }}">
        <div><label>Text</label><input name="label" type="text" required maxlength="60" value="{{ $l->label }}"></div>
        <div><label>Link</label><input name="url" type="text" required maxlength="300" value="{{ $l->url }}"></div>
        <div style="max-width:90px"><label>Order</label><input name="sort_order" type="number" min="0" max="999" value="{{ $l->sort_order }}"></div>
        <div class="menu-checks">
          <input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked($l->is_active)> Show</label>
          <label class="check"><input type="checkbox" name="new_tab" value="1" @checked($l->new_tab)> New tab</label>
        </div>
        <div class="btn-row"><button class="btn btn-dark btn-sm" type="submit">Save</button><button class="btn btn-danger btn-sm" type="submit" form="del-menu-{{ $l->id }}">Remove</button></div>
      </form>
      <form method="post" action="{{ route('admin.menus.delete', $l) }}" id="del-menu-{{ $l->id }}" data-confirm="Remove this link?">@csrf @method('DELETE')</form>
    @endforeach
    <form method="post" action="{{ route('admin.menus.store') }}" class="card form menu-row" style="border-style:dashed">
      @csrf <input type="hidden" name="location" value="{{ $loc }}"><input type="hidden" name="is_active" value="1">
      <div><label>Text</label><input name="label" type="text" required maxlength="60"></div>
      <div><label>Link</label><input name="url" type="text" required maxlength="300" placeholder="/pages/about-us"></div>
      <div style="max-width:90px"><label>Order</label><input name="sort_order" type="number" min="0" max="999" value="{{ (($links[$loc] ?? collect())->max('sort_order') ?? 0) + 10 }}"></div>
      <div class="menu-checks"><label class="check"><input type="checkbox" name="new_tab" value="1"> New tab</label></div>
      <div class="btn-row"><button class="btn btn-primary btn-sm" type="submit">Add link</button></div>
    </form>
  </div>
  @error('url')<span class="error-text">{{ $message }}</span>@enderror
@endforeach
@endsection
