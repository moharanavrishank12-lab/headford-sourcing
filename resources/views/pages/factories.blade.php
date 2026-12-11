@extends('layouts.site')
@section('title', $current ? $current->name . ' factories in India' : cms('seo.factories.title'))
@section('description', $current ? \Illuminate\Support\Str::limit('Verified ' . \Illuminate\Support\Str::lower($current->name) . ' factories in India, visited and scored by our team on site, documents, quality and capacity.', 165) : cms('seo.factories.description'))
@section('content')
<div class="container">
  <div class="page-head"><div><span class="eyebrow">{{ cms('factories.eyebrow') }}</span><h1>{{ cms('factories.title') }}</h1><p class="muted" style="margin:6px 0 0;max-width:720px">{{ cms('factories.intro') }}</p></div></div>
  <form method="get" class="card filter-bar filter-2">
    <div><label for="category">Category</label><select id="category" name="category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>@endforeach</select></div>
    <button class="btn btn-dark" type="submit">Filter</button>
  </form>
  @if ($factories->isEmpty())
    <div class="empty"><h3>No factories listed in this category yet</h3><p class="muted">Send a request and our team will find and visit one for you.</p><a class="btn btn-primary" href="{{ route('rfqs.create') }}">Send a sourcing request</a></div>
  @else
    <div class="grid grid-3">
      @foreach ($factories as $f)
        <div class="card">
          @if ($img = $f->category?->imageUrl())
            <figure class="cat-fig"><img class="cat-img" src="{{ $img }}" alt="{{ $f->category->name }} (illustration)" loading="lazy" width="400" height="300"><figcaption>Illustration of the category, not this factory's own photo</figcaption></figure>
          @endif
          <div style="display:flex;justify-content:space-between;gap:8px;align-items:start"><h3>{{ $f->displayName() }}</h3>@include('partials.verify-badge', ['supplier' => $f])</div>
          <p class="small muted" style="margin-bottom:8px">{{ collect([$f->city, $f->state])->filter()->join(', ') }}{{ $f->category ? ' · ' . $f->category->name : '' }}</p>
          <p class="small">{{ \Illuminate\Support\Str::limit($f->products, 140) }}</p>
          <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px">
            @if ($f->years_in_business)<span class="badge badge-grey">{{ $f->years_in_business }} years</span>@endif
            @if ($f->workers)<span class="badge badge-grey">~{{ $f->workers }} workers</span>@endif
            @if ($f->moq)<span class="badge badge-grey">MOQ {{ $f->moq }}</span>@endif
            @if ($f->products_count)<span class="badge badge-blue">{{ $f->products_count }} products</span>@endif
          </div>
          <a class="btn btn-ghost btn-sm" href="{{ route('rfqs.create', ['category' => $f->category_id]) }}">Request a quote</a>
        </div>
      @endforeach
    </div>
    {{ $factories->links('partials.pager') }}
  @endif
</div>
@endsection
