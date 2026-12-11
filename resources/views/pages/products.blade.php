@extends('layouts.site')
@section('title', $current ? $current->seoTitle() : cms('seo.products.title'))
@section('description', $current ? $current->seoDescription() : cms('seo.products.description'))
@section('content')
<div class="container">
  <div class="page-head"><div><span class="eyebrow">{{ cms('products.eyebrow') }}</span><h1>{{ $current ? $current->name . ' from our factories' : cms('products.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ $current?->short_description ? $current->short_description . '. ' : '' }}{{ cms('products.intro') }}</p></div>
    <a class="btn btn-ghost btn-sm" href="{{ route('vendor.register') }}">Indian manufacturer? List your products</a></div>
  <form method="get" class="card filter-bar">
    <div><label for="q">Search</label><input id="q" name="q" type="text" value="{{ request('q') }}" placeholder="e.g. tote, wallet, cushion"></div>
    <div><label for="category">Category</label><select id="category" name="category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach</select></div>
    <button class="btn btn-dark" type="submit">Search</button>
  </form>
  @if ($products->isEmpty())
    <div class="empty"><h3>No products match yet</h3><p class="muted">Tell us what you need and we will find the factory.</p><a class="btn btn-primary" href="{{ route('rfqs.create') }}">Send a sourcing request</a></div>
  @else
    <div class="grid grid-4">
      @foreach ($products as $p)
        <div class="card product-card">
          <div class="ph">@if ($p->image_path)<img src="{{ asset('uploads/' . $p->image_path) }}" alt="{{ $p->name }}" loading="lazy">@elseif ($ci = $p->category?->imageUrl())<img src="{{ $ci }}" alt="{{ $p->category->name }} (illustration)" loading="lazy"><span class="ph-tag">Illustration</span>@else{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}@endif</div>
          <div class="pc-body">
            <b>{{ $p->name }}</b>
            <span class="price">{{ $p->priceLabel() }} <span class="small muted">FOB</span></span>
            <span class="small muted">MOQ {{ $p->moq ? number_format($p->moq) . ' ' . $p->unit : 'on request' }} &middot; {{ $p->supplier->displayName() }}</span>
            <div>@include('partials.verify-badge', ['supplier' => $p->supplier])</div>
            <a class="btn btn-primary btn-sm" style="margin-top:auto" href="{{ route('rfqs.create', ['product' => $p->id]) }}">Get a quote</a>
          </div>
        </div>
      @endforeach
    </div>
    {{ $products->links('partials.pager') }}
  @endif
</div>
@endsection
