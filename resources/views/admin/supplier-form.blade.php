@extends('layouts.admin')
@section('title', $supplier->exists ? 'Edit factory' : 'Add factory')
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.suppliers') }}">&larr; Factories</a><h1>{{ $supplier->exists ? 'Edit ' . $supplier->name : 'Add factory' }}</h1></div></div>
<form method="post" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}" class="card form" style="max-width:920px">
  @csrf
  <div class="form-row">
    <div><label for="name">Company name (private)</label><input id="name" name="name" type="text" required value="{{ old('name', $supplier->name) }}"></div>
    <div><label for="public_alias">Name buyers see</label><input id="public_alias" name="public_alias" type="text" value="{{ old('public_alias', $supplier->public_alias) }}" placeholder="e.g. Leather goods factory, Agra"><div class="hint">Never the real name. Empty = category + city.</div></div>
  </div>
  <div class="form-row-3">
    <div><label for="category_id">Main category</label><select id="category_id" name="category_id"><option value="">-</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $supplier->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div><label for="state">State</label><select id="state" name="state"><option value="">-</option>@foreach ($states as $st)<option value="{{ $st }}" @selected(old('state', $supplier->state) === $st)>{{ $st }}</option>@endforeach</select></div>
    <div><label for="city">City</label><input id="city" name="city" type="text" value="{{ old('city', $supplier->city) }}"></div>
  </div>
  <div class="form-row-3">
    <div><label for="gstin">GSTIN</label><input id="gstin" name="gstin" type="text" maxlength="15" value="{{ old('gstin', $supplier->gstin) }}" style="text-transform:uppercase"></div>
    <div><label for="iec">IEC</label><input id="iec" name="iec" type="text" maxlength="10" value="{{ old('iec', $supplier->iec) }}" style="text-transform:uppercase"></div>
    <div><label for="docs_status">Documents</label><select id="docs_status" name="docs_status">@foreach (\App\Models\Supplier::DOCS as $k => $v)<option value="{{ $k }}" @selected(old('docs_status', $supplier->docs_status) === $k)>{{ $v }}</option>@endforeach</select></div>
  </div>
  <div><label for="products">Products they make</label><textarea id="products" name="products">{{ old('products', $supplier->products) }}</textarea></div>
  <div><label for="about">About (shown to buyers, no contact details)</label><textarea id="about" name="about">{{ old('about', $supplier->about) }}</textarea></div>
  <div class="form-row-3">
    <div><label for="moq">MOQ</label><input id="moq" name="moq" type="text" value="{{ old('moq', $supplier->moq) }}"></div>
    <div><label for="years_in_business">Years in business</label><input id="years_in_business" name="years_in_business" type="number" min="0" value="{{ old('years_in_business', $supplier->years_in_business) }}"></div>
    <div><label for="workers">Workers</label><input id="workers" name="workers" type="number" min="0" value="{{ old('workers', $supplier->workers) }}"></div>
  </div>
  <h3 style="margin-top:6px">Field visit</h3>
  <div class="form-row-3">
    <div><label for="visited_on">Visit date</label><input id="visited_on" name="visited_on" type="date" value="{{ old('visited_on', $supplier->visited_on?->format('Y-m-d')) }}"></div>
    <div><label for="field_score">Field score (0-10)</label><input id="field_score" name="field_score" type="number" min="0" max="10" value="{{ old('field_score', $supplier->field_score) }}"></div>
    <div style="align-self:end"><label class="check"><input type="checkbox" name="is_verified" value="1" @checked(old('is_verified', $supplier->is_verified))> Verified badge</label></div>
  </div>
  <div><label for="internal_notes">Internal notes (contact person, bank check, visit findings; never shown)</label><textarea id="internal_notes" name="internal_notes">{{ old('internal_notes', $supplier->internal_notes) }}</textarea></div>
  <button class="btn btn-primary" type="submit">Save factory</button>
  <p class="hint" style="margin:0">Approval and public listing are set from the Factories list, after documents are verified.</p>
</form>
@endsection
