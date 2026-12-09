@php $siteName = \App\Models\Setting::get('site_name'); $sup = auth()->user()->supplier; @endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('title', 'Supplier dashboard') · {{ $siteName }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=7">
  @include('partials.theme')
</head>
<body>
<div class="admin-top"><a class="brand" href="{{ route('vendor.dashboard') }}">{{ $siteName }} Supplier</a><button data-toggle="vendor-side" aria-controls="vendor-side" aria-expanded="false">Menu</button></div>
<div class="admin-shell">
  <aside class="admin-side side-vendor" id="vendor-side">
    <a class="brand" href="{{ route('vendor.dashboard') }}"><span class="brand-mark"><span></span></span>{{ $siteName }}</a>
    <div class="side-label" style="margin-top:-8px">Supplier panel</div>
    <div style="margin:0 12px 14px;font-weight:700">{{ $sup?->name }}</div>
    <nav>
      @foreach ([['vendor.dashboard', 'Overview'], ['vendor.leads', 'Buyer requests'], ['vendor.quotes', 'My quotes'], ['vendor.products', 'My products'], ['vendor.profile', 'Company profile']] as [$r, $label])
        <a href="{{ route($r) }}" class="{{ request()->routeIs($r) || ($r !== 'vendor.dashboard' && request()->routeIs($r . '.*')) || ($r === 'vendor.leads' && request()->routeIs('vendor.lead')) ? 'active' : '' }}">{{ $label }}</a>
      @endforeach
      <div class="side-label">Site</div>
      <a href="{{ route('products') }}" target="_blank" rel="noopener">View product catalogue</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" style="all:unset;display:block;cursor:pointer;color:#fff;padding:9px 12px;font-weight:600">Log out</button></form>
    </nav>
  </aside>
  <main class="admin-main">
    <div style="padding-top:20px">@include('partials.alerts')</div>
    @if ($sup && $sup->approval !== 'approved')
      <div class="note" style="margin-bottom:16px"><b>{{ $sup->approval === 'rejected' ? 'Your account was not approved.' : 'Your account is waiting for approval.' }}</b>
        {{ $sup->approval === 'rejected' ? 'Please contact our team.' : 'Our team will check your GST/IEC documents and visit your factory. Meanwhile, add your products; they go live after approval.' }}</div>
    @endif
    @yield('content')
  </main>
</div>
<script src="{{ asset('js/app.js') }}?v=6"></script>
@stack('scripts')
</body>
</html>
