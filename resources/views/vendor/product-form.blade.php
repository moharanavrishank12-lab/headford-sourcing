@extends('layouts.vendor')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('vendor.products') }}">← My products</a><h1>{{ $product->exists ? 'Edit product' : 'Add product' }}</h1></div></div>
<form method="post" action="{{ $product->exists ? route('vendor.products.update', $product) : route('vendor.products.store') }}" enctype="multipart/form-data" class="card form" style="max-width:820px">
  @csrf
  <div class="form-row">
    <div><label for="name">Product name</label><input id="name" name="name" type="text" required value="{{ old('name', $product->name) }}"></div>
    <div><label for="category_id">Category</label><select id="category_id" name="category_id" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  </div>
  <div><label for="description">Description</label><textarea id="description" name="description" placeholder="Material, sizes, colours, packaging, customisation. No phone, email or website.">{{ old('description', $product->description) }}</textarea></div>
  <div class="form-row-3">
    <div><label for="price_usd_min">Price from (USD, FOB)</label><input id="price_usd_min" name="price_usd_min" type="number" step="0.0001" min="0" value="{{ old('price_usd_min', $product->price_usd_min) }}"></div>
    <div><label for="price_usd_max">Price to (USD)</label><input id="price_usd_max" name="price_usd_max" type="number" step="0.0001" min="0" value="{{ old('price_usd_max', $product->price_usd_max) }}"></div>
    <div><label for="moq">MOQ</label><input id="moq" name="moq" type="number" min="1" value="{{ old('moq', $product->moq) }}"></div>
  </div>
  <div class="form-row">
    <div><label for="unit">Unit</label><select id="unit" name="unit">@foreach (['pcs' => 'Pieces', 'sets' => 'Sets', 'pairs' => 'Pairs', 'kg' => 'Kg'] as $k => $v)<option value="{{ $k }}" @selected(old('unit', $product->unit) === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label for="image">Photo</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG or WebP, up to 4 MB.{{ $product->image_path ? ' Leave empty to keep the current photo.' : '' }}</div></div>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Show in catalogue</label>
  <button class="btn btn-primary" type="submit">Save product</button>
</form>
@endsection
