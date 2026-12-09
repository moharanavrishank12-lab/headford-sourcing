@extends('layouts.site')
@section('title', cms('seo.supplier.title'))
@section('description', cms('seo.supplier.description'))
@section('content')
<div class="narrow" style="max-width:760px">
  <div class="page-head"><div><span class="eyebrow">Indian manufacturers</span><h1>{{ cms('supplier.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('supplier.intro') }}</p></div></div>
  <form method="post" action="{{ route('vendor.register') }}" class="card form">
    @csrf
    <div class="form-row">
      <div><label for="company">Company name (as on GST)</label><input id="company" name="company" type="text" required value="{{ old('company') }}"></div>
      <div><label for="category_id">Main product category</label><select id="category_id" name="category_id" required><option value="">Choose</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    </div>
    <div class="form-row">
      <div><label for="gstin">GSTIN</label><input id="gstin" name="gstin" type="text" required maxlength="15" value="{{ old('gstin') }}" placeholder="09ABCDE1234F1Z5" style="text-transform:uppercase"></div>
      <div><label for="iec">IEC (if you export already)</label><input id="iec" name="iec" type="text" maxlength="10" value="{{ old('iec') }}" style="text-transform:uppercase"></div>
    </div>
    <div class="form-row">
      <div><label for="state">State</label><select id="state" name="state" required><option value="">Choose</option>@foreach ($states as $s)<option value="{{ $s }}" @selected(old('state') === $s)>{{ $s }}</option>@endforeach</select></div>
      <div><label for="city">City</label><input id="city" name="city" type="text" required value="{{ old('city') }}"></div>
    </div>
    <div><label for="products">What do you make?</label><textarea id="products" name="products" required placeholder="e.g. Leather bags and wallets, cowhide and buffalo, 80 workers, export to Europe">{{ old('products') }}</textarea></div>
    <div class="form-row">
      <div><label for="name">Owner or manager name</label><input id="name" name="name" type="text" required value="{{ old('name') }}"></div>
      <div><label for="phone">Mobile / WhatsApp</label><input id="phone" name="phone" type="tel" required value="{{ old('phone') }}"><div class="hint">Only our team sees this.</div></div>
    </div>
    <div><label for="email">Login email</label><input id="email" name="email" type="email" required value="{{ old('email') }}"></div>
    <div class="form-row">
      <div><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><div class="hint">8+ characters with letters and numbers.</div></div>
      <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
    </div>
    <label class="check check-terms"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))> I agree to the <a href="{{ route('legal', 'supplier-terms') }}" target="_blank">Supplier terms</a>, including a factory visit and no direct contact with buyers before an order.</label>
    @include('partials.honeypot')
    @include('partials.captcha')
    <button class="btn btn-primary" type="submit">Register factory</button>
    <p class="small" style="margin:0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
  </form>
</div>
@include('partials.faqs', ['page' => 'supplier', 'heading' => 'Questions factories ask'])
@endsection
