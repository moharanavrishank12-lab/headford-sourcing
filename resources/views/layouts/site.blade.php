@php $siteName = \App\Models\Setting::get('site_name'); $wa = \App\Models\Setting::get('whatsapp_number'); $logo = cms_img('site.logo'); $announce = cms('site.announcement'); @endphp
<!doctype html>
<html lang="en-US">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @php
    $metaTitle = trim(html_entity_decode($__env->yieldContent('title'), ENT_QUOTES)) ?: cms('seo.home.title');
    $metaDesc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode($__env->yieldContent('description'), ENT_QUOTES))) ?: cms('seo.default_description'), 165);
    $fullTitle = request()->routeIs('home') ? $siteName . ' | ' . $metaTitle : $metaTitle . ' | ' . $siteName;
    $canonical = \App\Support\Seo::canonical();
    $robots = trim($__env->yieldContent('robots')) ?: \App\Support\Seo::robots();
    $ogImage = trim($__env->yieldContent('og_image')) ?: \App\Support\Seo::shareImage();
    $gv = cms('seo.google_verification'); $bv = cms('seo.bing_verification');
  @endphp
  <title>{{ $fullTitle }}</title>
  <meta name="description" content="{{ $metaDesc }}">
  <meta name="robots" content="{{ $robots }}">
  @if (str_starts_with($robots, 'index'))<link rel="canonical" href="{{ $canonical }}">@endif
  <meta property="og:site_name" content="{{ $siteName }}">
  <meta property="og:locale" content="en_US">
  <meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}">
  <meta property="og:title" content="{{ $metaTitle }}">
  <meta property="og:description" content="{{ $metaDesc }}">
  <meta property="og:url" content="{{ $canonical }}">
  <meta property="og:image" content="{{ $ogImage }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $metaTitle }}">
  <meta name="twitter:description" content="{{ $metaDesc }}">
  <meta name="twitter:image" content="{{ $ogImage }}">
  @if (preg_match('/^[A-Za-z0-9_\-]+$/', $gv))<meta name="google-site-verification" content="{{ $gv }}">@endif
  @if (preg_match('/^[A-Za-z0-9_\-]+$/', $bv))<meta name="msvalidate.01" content="{{ $bv }}">@endif
  <meta name="theme-color" content="#3b3e48">
  <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
  <link rel="icon" href="{{ asset('images/icon.svg') }}" type="image/svg+xml">
  <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
  <link rel="alternate" type="application/rss+xml" title="{{ $siteName }} guides" href="{{ route('blog.feed') }}">
  @stack('head')
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=7">
  @include('partials.theme')
</head>
<body>
@if ($announce !== '')<div class="announce">{{ $announce }}</div>@endif
<header class="site-header">
  <div class="container nav">
    <a class="brand" href="{{ route('home') }}">@if ($logo)<img class="brand-logo" src="{{ $logo }}" alt="{{ $siteName }}">@else<span class="brand-mark"><span></span></span>{{ $siteName }}@endif</a>
    <button class="nav-toggle" data-toggle="main-nav" aria-expanded="false" aria-controls="main-nav">Menu</button>
    <nav class="nav-links" id="main-nav">
      @foreach (\App\Support\Menus::get('header') as $l)
        <a href="{{ $l['url'] }}" class="{{ \App\Support\Menus::isActive($l['url']) ? 'active' : '' }}" @if ($l['new_tab']) target="_blank" rel="noopener" @endif>{{ $l['label'] }}</a>
      @endforeach
      @auth
        <a href="{{ auth()->user()->homeRoute() }}" class="btn btn-blue btn-sm">My dashboard</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm" type="submit">Log out</button></form>
      @else
        <a href="{{ route('login') }}">Log in</a>
        @if (($factoryCta = cms('site.header_factory_cta')) !== '')
          <a href="{{ route('vendor.register') }}" class="btn btn-blue btn-sm nav-factory {{ request()->routeIs('vendor.register') ? 'active' : '' }}">{{ $factoryCta }}</a>
        @endif
        <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ cms('site.header_cta') }}</a>
      @endauth
    </nav>
  </div>
</header>
@guest
  @if (($factoryCta = cms('site.header_factory_cta')) !== '' && ! request()->routeIs('vendor.register'))
    <div class="factory-strip"><a href="{{ route('vendor.register') }}">{{ cms('site.factory_strip_lead') }} <span>{{ cms('site.factory_strip_link') }} &rarr;</span></a></div>
  @endif
@endguest

<main>
  @hasSection('flush')
    @include('partials.alerts', ['wrap' => true])
    @yield('content')
  @else
    <div class="container" style="padding-top:24px">@include('partials.alerts')</div>
    @yield('content')
  @endif
</main>

<footer class="site-footer">
  <div class="container">
    <div class="foot-grid">
      <div>
        <a class="brand" href="{{ route('home') }}" style="color:#fff">@if ($logo)<img class="brand-logo brand-logo-foot" src="{{ $logo }}" alt="{{ $siteName }}">@else<span class="brand-mark" style="background:#fff"><span></span></span>{{ $siteName }}@endif</a>
        <p style="margin-top:12px;max-width:400px">{{ cms('site.tagline') }}</p>
      </div>
      @foreach (['footer_brands' => 'site.footer_col1_title', 'footer_company' => 'site.footer_col2_title'] as $loc => $titleKey)
      <div>
        <h4>{{ cms($titleKey) }}</h4>
        <ul>
          @foreach (\App\Support\Menus::get($loc) as $l)
            <li><a href="{{ $l['url'] }}" @if ($l['new_tab']) target="_blank" rel="noopener" @endif>{{ $l['label'] }}</a></li>
          @endforeach
        </ul>
      </div>
      @endforeach
    </div>
    <div class="foot-bottom">{{ cms('site.footer_bottom') }}</div>
  </div>
</footer>
@if ($wa)
  <a class="wa-float" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}" target="_blank" rel="noopener">WhatsApp us</a>
@endif
<script src="{{ asset('js/app.js') }}?v=6"></script>
@php
  $ld = [\App\Support\Seo::organization(), \App\Support\Seo::website()];
  if (! request()->routeIs('home') && str_starts_with($robots, 'index')) {
      $trail = [['Home', url('/')]];
      if (request()->routeIs('blog.show')) { $trail[] = [cms('blog.eyebrow'), route('blog')]; }
      $trail[] = [$metaTitle, $canonical];
      $ld[] = \App\Support\Seo::breadcrumbs($trail);
  }
@endphp
{{ \App\Support\Seo::graph(array_merge($ld, \App\Support\Seo::extra())) }}
@stack('scripts')
</body>
</html>
