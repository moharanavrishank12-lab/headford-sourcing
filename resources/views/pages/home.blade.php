@extends('layouts.site')
@section('flush', true)
@section('title', cms('seo.home.title'))
@section('description', cms('seo.home.description'))
@section('content')
@php
  $in = $example['india']; $cn = $example['china']; $cat = $example['category'];
  $m = fn ($v) => '$' . number_format($v, 0);
  $heroImg = cms_img('home.hero_image');
@endphp
<section class="hero">
  <div class="container hero-grid">
    <div>
      <span class="eyebrow">{{ cms('home.hero_eyebrow') }}</span>
      <h1>{{ cms('home.hero_title') }}</h1>
      <p class="lead">{{ cms('home.hero_text') }}</p>
      <div class="btn-row">
        <a class="btn btn-primary" href="{{ route('register') }}">{{ cms('home.hero_cta1') }}</a>
        <a class="btn btn-ghost" href="{{ route('calculator') }}">{{ cms('home.hero_cta2') }}</a>
      </div>
      @if ($points = cms_lines('home.hero_points'))
        <ul class="hero-points">@foreach ($points as $pt)<li>{{ $pt }}</li>@endforeach</ul>
      @endif
    </div>
    @if ($heroImg)
      <img class="hero-img" src="{{ $heroImg }}" alt="{{ cms('home.hero_title') }}">
    @else
    <aside class="manifest" aria-label="Example US landed cost, India versus China">
      <div class="manifest-head"><strong>{{ cms('home.compare_title') }}</strong><span>1,000 {{ \Illuminate\Support\Str::lower($cat->name ?? 'units') }} @ $6.00</span></div>
      <div class="manifest-body">
        <div class="manifest-row"><span></span><b>India</b><b>China</b></div>
        <div class="manifest-row"><span>Factory price (FOB)</span><b>{{ $m($in['fob']) }}</b><b>{{ $m($cn['fob']) }}</b></div>
        <div class="manifest-row"><span>US duty rate</span><b>{{ rtrim(rtrim(number_format($in['duty_rate'], 1), '0'), '.') }}%</b><b>{{ rtrim(rtrim(number_format($cn['duty_rate'], 1), '0'), '.') }}%</b></div>
        <div class="manifest-row"><span>US duty</span><b>{{ $m($in['duty']) }}</b><b>{{ $m($cn['duty']) }}</b></div>
        <div class="manifest-row"><span>Freight, fees, broker</span><b>{{ $m($in['freight'] + $in['insurance'] + $in['mpf'] + $in['hmf'] + $in['broker']) }}</b><b>{{ $m($cn['freight'] + $cn['insurance'] + $cn['mpf'] + $cn['hmf'] + $cn['broker']) }}</b></div>
        <div class="manifest-total"><span>Landed per unit</span><span>${{ number_format($in['per_unit'], 2) }} &nbsp;vs&nbsp; ${{ number_format($cn['per_unit'], 2) }}</span></div>
      </div>
      <div class="manifest-foot">{{ cms('home.compare_note') }}</div>
    </aside>
    @endif
  </div>
</section>

<section class="section">
  <div class="container">
    <span class="eyebrow">{{ cms('home.how_eyebrow') }}</span>
    <h2>{{ cms('home.how_title') }}</h2>
    <div class="grid grid-4" style="margin-top:24px">
      @foreach ([1, 2, 3, 4] as $i)
        <div class="card step"><span class="step-num">{{ $i }}</span><h3>{{ cms("home.step{$i}_title") }}</h3><p class="muted">{{ cms("home.step{$i}_text") }}</p></div>
      @endforeach
    </div>
    <p style="margin-top:18px"><a href="{{ route('how') }}">{{ cms('home.how_link') }}</a></p>
  </div>
</section>

<section class="section" style="background:var(--blue-soft)">
  <div class="container">
    <span class="eyebrow">{{ cms('home.source_eyebrow') }}</span>
    <h2>{{ cms('home.source_title') }}</h2>
    <p class="muted" style="max-width:640px">{{ cms('home.source_text') }}</p>
    <div class="grid grid-3" style="margin-top:24px">
      @foreach ($categories as $c)
        <a class="card card-link" href="{{ route('products', ['category' => $c->slug]) }}">
          @if ($img = $c->imageUrl())<img class="cat-img" src="{{ $img }}" alt="{{ $c->name }} made in India (illustration)" loading="lazy" width="400" height="300">@endif
          <h3>{{ $c->name }}</h3>
          <p class="muted small">{{ $c->short_description }}</p>
          @include('partials.compliance-badge', ['category' => $c])
        </a>
      @endforeach
    </div>
  </div>
</section>

@if ($products->isNotEmpty())
<section class="section" style="padding-bottom:0">
  <div class="container">
    <div style="display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap"><div><span class="eyebrow">{{ cms('home.products_eyebrow') }}</span><h2>{{ cms('home.products_title') }}</h2></div><a class="btn btn-ghost btn-sm" href="{{ route('products') }}">All products</a></div>
    <div class="grid grid-4" style="margin-top:20px">
      @foreach ($products as $p)
        <a class="card product-card card-link" href="{{ route('rfqs.create', ['product' => $p->id]) }}">
          <div class="ph">@if ($p->image_path)<img src="{{ asset('uploads/' . $p->image_path) }}" alt="{{ $p->name }}" loading="lazy">@elseif ($ci = $p->category?->imageUrl())<img src="{{ $ci }}" alt="{{ $p->category->name }} (illustration)" loading="lazy"><span class="ph-tag">Illustration</span>@else{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}@endif</div>
          <div class="pc-body"><b>{{ $p->name }}</b><span class="price">{{ $p->priceLabel() }} <span class="small muted">FOB</span></span><span class="small muted">MOQ {{ $p->moq ? number_format($p->moq) . ' ' . $p->unit : 'on request' }} &middot; {{ $p->supplier->city }}</span></div>
        </a>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="section">
  <div class="container">
    <span class="eyebrow">{{ cms('home.why_eyebrow') }}</span>
    <h2>{{ cms('home.why_title') }}</h2>
    <div class="grid grid-2" style="margin-top:24px">
      @foreach ([1, 2, 3, 4] as $i)
        <div class="card"><h3>{{ cms("home.why{$i}_title") }}</h3><p class="muted">{{ cms("home.why{$i}_text") }}</p></div>
      @endforeach
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="band-dark">
      <div>
        <h2>{{ cms('home.calc_title') }}</h2>
        <p>{{ cms('home.calc_text') }}</p>
      </div>
      <div><a class="btn btn-primary" href="{{ route('calculator') }}">{{ cms('home.calc_cta') }}</a></div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="card" style="background:var(--orange-soft);border-color:var(--orange);display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap;padding:28px">
      <div><h2 style="margin-bottom:6px">{{ cms('home.factory_title') }}</h2><p style="margin:0">{{ cms('home.factory_text') }}</p></div>
      <a class="btn btn-dark" href="{{ route('vendor.register') }}">{{ cms('home.factory_cta') }}</a>
    </div>
  </div>
</section>

@include('partials.faqs', ['page' => 'home', 'heading' => cms('home.faq_title')])
@endsection
