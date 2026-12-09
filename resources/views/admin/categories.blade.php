@extends('layouts.admin')
@section('title', 'Categories and US duty')
@section('content')
<div class="page-head"><h1>Categories and US duty</h1></div>
<p class="note small"><b>Important:</b> the US base duty rates are starting estimates for each product family. The real rate depends on each product's 10-digit HTS code: confirm with a US customs broker or hts.usitc.gov before quoting, and update here when tariffs change.</p>
<div class="grid">
  @foreach ($categories as $c)
    <form method="post" action="{{ route('admin.categories.update', $c) }}" class="card form">
      @csrf
      <div class="form-row-3">
        <div><label>Name</label><input name="name" type="text" required value="{{ $c->name }}"></div>
        <div><label>US base duty % (estimate)</label><input name="us_mfn_rate" type="number" step="0.01" min="0" required value="{{ $c->us_mfn_rate }}"></div>
        <div><label>China old list duty % (for comparison)</label><input name="china_list_rate" type="number" step="0.01" min="0" required value="{{ $c->china_list_rate }}"></div>
      </div>
      <div class="form-row-3">
        <div><label>Short description</label><input name="short_description" type="text" value="{{ $c->short_description }}"></div>
        <div><label>Typical HTS</label><input name="hts_hint" type="text" value="{{ $c->hts_hint }}"></div>
        <div><label>Rules</label><select name="compliance">@foreach (\App\Models\Category::COMPLIANCE as $k => $v)<option value="{{ $k }}" @selected($c->compliance === $k)>{{ $v }}</option>@endforeach</select></div>
      </div>
      <div><label>Rule note (shown to buyers and factories)</label><textarea name="compliance_note" style="min-height:70px">{{ $c->compliance_note }}</textarea></div>
      <div class="form-row"><div><label>Google title for this category page (optional, up to 70)</label><input name="seo_title" type="text" maxlength="70" value="{{ $c->seo_title }}" placeholder="{{ $c->name }} from India"></div><div><label>Google description (optional, up to 170)</label><input name="seo_description" type="text" maxlength="170" value="{{ $c->seo_description }}" placeholder="Made from the short description if empty"></div></div>
      <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap">
        <div style="max-width:120px"><label>Order</label><input name="sort_order" type="number" min="0" value="{{ $c->sort_order }}"></div>
        <input type="hidden" name="is_active" value="0"><label class="check" style="align-self:end"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> Active</label>
        <button class="btn btn-dark btn-sm" type="submit" style="align-self:end">Save {{ $c->name }}</button>
      </div>
    </form>
  @endforeach
  <form method="post" action="{{ route('admin.categories.store') }}" class="card form" style="border-style:dashed">
    @csrf
    <h3>Add a category</h3>
    <div class="form-row-3">
      <div><label>Name</label><input name="name" type="text" required></div>
      <div><label>US base duty %</label><input name="us_mfn_rate" type="number" step="0.01" min="0" required value="5"></div>
      <div><label>China old list duty %</label><input name="china_list_rate" type="number" step="0.01" min="0" required value="7.5"></div>
    </div>
    <div class="form-row-3">
      <div><label>Short description</label><input name="short_description" type="text"></div>
      <div><label>Typical HTS</label><input name="hts_hint" type="text"></div>
      <div><label>Rules</label><select name="compliance">@foreach (\App\Models\Category::COMPLIANCE as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    </div>
    <div><label>Rule note</label><textarea name="compliance_note" style="min-height:70px"></textarea></div>
    <input type="hidden" name="is_active" value="1">
    <button class="btn btn-primary btn-sm" type="submit">Add category</button>
  </form>
</div>
@endsection
