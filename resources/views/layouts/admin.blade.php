@php $siteName = \App\Models\Setting::get('site_name'); @endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Admin') · {{ $siteName }} admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=7">
  @include('partials.theme')
</head>
<body>
<div class="admin-top"><a class="brand" href="{{ route('admin.dashboard') }}">{{ $siteName }}</a><button data-toggle="admin-side" aria-controls="admin-side" aria-expanded="false">Menu</button></div>
<div class="admin-shell">
  <aside class="admin-side" id="admin-side">
    <a class="brand" href="{{ route('admin.dashboard') }}"><span class="brand-mark"><span></span></span>{{ $siteName }}</a>
    <nav>
      @php $nav = [['admin.dashboard', 'Overview'], ['admin.rfqs', 'Buyer requests'], ['admin.orders', 'Orders'], ['admin.suppliers', 'Factories'], ['admin.products', 'Product review'], ['admin.users', 'People'], ['admin.enquiries', 'Enquiries']]; @endphp
      @foreach ($nav as [$r, $label])
        <a href="{{ route($r) }}" class="{{ request()->routeIs($r) || ($r !== 'admin.dashboard' && request()->routeIs(\Illuminate\Support\Str::beforeLast($r, 's') . '*')) ? 'active' : '' }}">{{ $label }}</a>
      @endforeach
      <div class="side-label">Website</div>
      @foreach ([['admin.content', 'Page texts'], ['admin.posts', 'Blog & pages'], ['admin.faqs', 'FAQs'], ['admin.menus', 'Menus'], ['admin.media', 'Images'], ['admin.appearance', 'Logo & colors']] as [$r, $label])
        <a href="{{ route($r) }}" class="{{ request()->routeIs($r) || request()->routeIs($r . '.*') ? 'active' : '' }}">{{ $label }}</a>
      @endforeach
      <div class="side-label">Setup</div>
      <a href="{{ route('admin.categories') }}" class="{{ request()->routeIs('admin.categories*') ? 'active' : '' }}">Categories & US duty</a>
      <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">Rates & settings</a>
      <a href="{{ route('admin.teams') }}" class="{{ request()->routeIs('admin.teams*') ? 'active' : '' }}">AI teams</a>
      <a href="{{ route('admin.autopilot') }}" class="{{ request()->routeIs('admin.autopilot*') ? 'active' : '' }}">Autopilot</a>
      <a href="{{ route('admin.maintenance') }}" class="{{ request()->routeIs('admin.maintenance*') ? 'active' : '' }}">Updates</a>
      <a href="{{ route('admin.activity') }}" class="{{ request()->routeIs('admin.activity*') ? 'active' : '' }}">Activity log</a>
      <a href="{{ route('admin.2fa.setup') }}" class="{{ request()->routeIs('admin.2fa*') ? 'active' : '' }}">2-step login</a>
      <a href="{{ route('admin.account') }}" class="{{ request()->routeIs('admin.account*') ? 'active' : '' }}">My account</a>
      <div class="side-label">Site</div>
      <a href="{{ route('home') }}" target="_blank" rel="noopener">View website</a>
      <form method="post" action="{{ route('logout') }}">@csrf<button type="submit" style="all:unset;display:block;cursor:pointer;color:#fff;padding:9px 12px;font-weight:600">Log out</button></form>
    </nav>
  </aside>
  <main class="admin-main">
    <div style="padding-top:20px">@include('partials.alerts')</div>
    @yield('content')
  </main>
</div>
@stack('scripts')
<script src="{{ asset('js/app.js') }}?v=6"></script>
</body>
</html>
