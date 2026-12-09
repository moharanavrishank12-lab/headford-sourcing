@extends('layouts.site')
@section('title', 'New sourcing request')
@section('content')
<div class="narrow">
  <div class="page-head"><div><span class="eyebrow">Free</span><h1>What would you like to make?</h1><p class="muted" style="margin:6px 0 0">The more detail you give, the better the quotes. Our minimum bulk order is ${{ number_format($minOrder) }} at factory price; samples first are welcome.</p></div></div>
  @if ($product)
    <div class="note note-blue small" style="margin-bottom:16px">Quoting for <b>{{ $product->name }}</b> from a {{ $product->supplier->displayName() }} ({{ $product->priceLabel() }} FOB, MOQ {{ $product->moq ? number_format($product->moq) : 'on request' }}). Change anything below to match your spec.</div>
  @endif
  <form method="post" action="{{ route('rfqs.store') }}" enctype="multipart/form-data" class="card form">
    @csrf
    @if ($product)<input type="hidden" name="product_id" value="{{ $product->id }}">@endif
    <div class="form-row">
      <div><label for="product_name">Product</label><input id="product_name" name="product_name" type="text" required maxlength="150" value="{{ old('product_name', $product?->name) }}" placeholder="e.g. Full-grain leather tote, 14 in"></div>
      <div><label for="category_id">Category</label>
        <select id="category_id" name="category_id" required>
          <option value="">Choose</option>
          @foreach ($categories as $c)<option value="{{ $c->id }}" data-compliance="{{ $c->compliance }}" data-note="{{ $c->compliance_note }}" @selected(old('category_id', $selected) == $c->id)>{{ $c->name }}</option>@endforeach
        </select></div>
    </div>
    <div id="rfq-bis" class="note small" hidden><strong>US rules:</strong> <span></span></div>
    <div><label for="description">Specification</label><textarea id="description" name="description" required maxlength="3000" placeholder="Material, size, colors, hardware, lining, packaging, your logo or label, certifications">{{ old('description', $product?->description) }}</textarea><div class="hint">Please don't include phone numbers or emails here; factories see this text.</div></div>
    <div class="form-row-3">
      <div><label for="quantity">Quantity</label><input id="quantity" name="quantity" type="number" min="1" required value="{{ old('quantity', $product?->moq) }}"></div>
      <div><label for="unit">Unit</label><select id="unit" name="unit">@foreach (['pcs' => 'Pieces', 'sets' => 'Sets', 'pairs' => 'Pairs', 'kg' => 'Kg'] as $k => $v)<option value="{{ $k }}" @selected(old('unit', $product?->unit) === $k)>{{ $v }}</option>@endforeach</select></div>
      <div><label for="target_price_usd">Target landed price (USD/unit)</label><input id="target_price_usd" name="target_price_usd" type="number" min="0" step="0.01" value="{{ old('target_price_usd') }}"><div class="hint">Optional. Kept private from factories.</div></div>
    </div>
    <div class="form-row">
      <div><label for="ship_to_state">Ship to (US state)</label><input id="ship_to_state" name="ship_to_state" type="text" value="{{ old('ship_to_state', auth()->user()->state) }}"></div>
      <div><label for="needed_by">Needed in warehouse by</label><input id="needed_by" name="needed_by" type="date" value="{{ old('needed_by') }}"></div>
    </div>
    <div><label for="reference_link">Reference link (your listing, a competitor, a mood board)</label><input id="reference_link" name="reference_link" type="url" value="{{ old('reference_link') }}" placeholder="https://"><div class="hint">Only our team sees this link.</div></div>
    <div><label for="image">Photo or sketch</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG or WebP, up to 4 MB.</div></div>
    <button class="btn btn-primary" type="submit">Send request</button>
  </form>
</div>
@endsection
