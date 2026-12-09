@extends('layouts.vendor')
@section('title', 'Company profile')
@section('content')
<div class="page-head"><div><h1>Company profile</h1><p class="muted" style="margin:6px 0 0">Status: <b>{{ ucfirst($supplier->approval) }}</b> &middot; {{ $supplier->docsLabel() }} &middot; {{ $supplier->is_verified ? 'Verified factory (' . $supplier->field_score . '/10)' : 'Factory visit pending' }}</p></div></div>
<p class="note small" style="max-width:900px">Buyers see your factory as <b>{{ $supplier->displayName() }}</b>, never your company name or contact details. Changing your company name, GSTIN or IEC sends your documents back for checking.</p>
<form method="post" action="{{ route('vendor.profile.save') }}" class="card form" style="max-width:900px">
  @csrf
  <div class="form-row">
    <div><label for="company">Company name (as on GST)</label><input id="company" name="company" type="text" required value="{{ old('company', $supplier->name) }}"></div>
    <div><label for="category_id">Main category</label><select id="category_id" name="category_id" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $supplier->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  </div>
  <div class="form-row">
    <div><label for="gstin">GSTIN</label><input id="gstin" name="gstin" type="text" required maxlength="15" value="{{ old('gstin', $supplier->gstin) }}" style="text-transform:uppercase"></div>
    <div><label for="iec">IEC</label><input id="iec" name="iec" type="text" maxlength="10" value="{{ old('iec', $supplier->iec) }}" style="text-transform:uppercase"></div>
  </div>
  <div class="form-row">
    <div><label for="state">State</label><select id="state" name="state" required>@foreach ($states as $s)<option value="{{ $s }}" @selected(old('state', $supplier->state) === $s)>{{ $s }}</option>@endforeach</select></div>
    <div><label for="city">City</label><input id="city" name="city" type="text" required value="{{ old('city', $supplier->city) }}"></div>
  </div>
  <div><label for="products">Products you make</label><textarea id="products" name="products">{{ old('products', $supplier->products) }}</textarea></div>
  <div><label for="about">About your factory</label><textarea id="about" name="about" placeholder="Year started, machines, export markets, certifications">{{ old('about', $supplier->about) }}</textarea><div class="hint">No phone numbers, emails or websites: they are removed automatically.</div></div>
  <div class="form-row-3">
    <div><label for="moq">Typical MOQ</label><input id="moq" name="moq" type="text" value="{{ old('moq', $supplier->moq) }}"></div>
    <div><label for="years_in_business">Years in business</label><input id="years_in_business" name="years_in_business" type="number" min="0" value="{{ old('years_in_business', $supplier->years_in_business) }}"></div>
    <div><label for="workers">Workers</label><input id="workers" name="workers" type="number" min="0" value="{{ old('workers', $supplier->workers) }}"></div>
  </div>
  <h3 style="margin-top:6px">Contact person and login</h3>
  <div class="form-row">
    <div><label for="name">Name</label><input id="name" name="name" type="text" required value="{{ old('name', $user->name) }}"></div>
    <div><label for="phone">Mobile / WhatsApp</label><input id="phone" name="phone" type="tel" required value="{{ old('phone', $user->phone) }}"></div>
  </div>
  <div class="form-row-3">
    <div><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
    <div><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password"></div>
    <div><label for="password_confirmation">Confirm</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
  </div>
  <button class="btn btn-dark" type="submit">Save profile</button>
</form>
@endsection
