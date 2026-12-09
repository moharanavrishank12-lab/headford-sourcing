@extends('layouts.site')
@section('title', cms('seo.calculator.title'))
@section('description', cms('seo.calculator.description'))
@php \App\Support\Seo::add(['@type' => 'WebApplication', 'name' => cms('calculator.title'), 'url' => route('calculator'), 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Any', 'browserRequirements' => 'Requires JavaScript', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'], 'description' => cms('seo.calculator.description')]); @endphp
@section('content')
<div class="container">
  <div class="page-head"><div><span class="eyebrow">{{ cms('calculator.eyebrow') }}</span><h1>{{ cms('calculator.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('calculator.intro') }}</p></div></div>
  <div class="calc">
    <form id="calc-form" class="card form" novalidate>
      <div>
        <label for="category">Product category</label>
        <select id="category" name="category">
          @foreach ($categories as $c)
            <option value="{{ $c->id }}" data-mfn="{{ $c->us_mfn_rate }}" data-list="{{ $c->china_list_rate }}" data-hts="{{ $c->hts_hint }}" data-note="{{ $c->compliance === 'labeling' ? $c->compliance_note : '' }}">{{ $c->name }}</option>
          @endforeach
        </select>
        <div class="hint" id="hts-hint"></div>
      </div>
      <div id="label-note" class="note small" hidden></div>
      <div class="form-row">
        <div><label for="price_india">Factory price in India (USD/unit)</label><input id="price_india" name="price_india" type="number" step="0.01" min="0" value="6.00"></div>
        <div><label for="price_china">Factory price in China (USD/unit)</label><input id="price_china" name="price_china" type="number" step="0.01" min="0" value="6.00"><div class="hint">Use your current China price if you have one.</div></div>
      </div>
      <div class="form-row">
        <div><label for="quantity">Quantity (units)</label><input id="quantity" name="quantity" type="number" min="1" step="1" value="1000"></div>
        <div><label for="mode">Shipping</label><select id="mode" name="mode"><option value="sea">Sea freight</option><option value="air">Air freight</option></select></div>
      </div>
      <div class="form-row">
        <div><label for="mfn_rate">US base duty for this HTS code (%)</label><input id="mfn_rate" name="mfn_rate" type="number" min="0" step="0.1" value="10"></div>
        <div><label for="china_list_rate">Extra China list duty (%)</label><select id="china_list_rate" name="china_list_rate"><option value="0">0% (not on a list)</option><option value="7.5">7.5% (List 4A)</option><option value="25">25% (Lists 1-3)</option></select></div>
      </div>
      <div class="form-row">
        <div><label for="freight_usd">Freight total (USD)</label><input id="freight_usd" name="freight_usd" type="number" min="0" step="1" placeholder="Leave empty to estimate"><div class="hint">Empty = {{ rtrim(rtrim(number_format($settings['freight_rate'], 1), '0'), '.') }}% of factory value.</div></div>
        <div><label for="broker_usd">Customs broker (USD)</label><input id="broker_usd" name="broker_usd" type="number" min="0" step="1" value="{{ (int) $settings['broker_fee'] }}"></div>
      </div>
      <div class="form-row">
        <div><label for="inland_usd">Port to warehouse (USD)</label><input id="inland_usd" name="inland_usd" type="number" min="0" step="1" value="0"></div>
        <div style="align-self:end"><label class="check"><input type="checkbox" id="include_fee" name="include_fee" value="1" checked> Include our sourcing fee (India)</label></div>
      </div>
      <p class="hint" style="margin:0">{{ \App\Models\Setting::get('tariff_note') }}</p>
    </form>

    <div class="calc-result">
      <div class="card">
        <div class="per-unit compare">
          <div><div class="small" style="font-weight:700">India, per unit</div><div class="big-number" id="r-in-unit">$0</div></div>
          <div><div class="small" style="font-weight:700">China, per unit</div><div class="big-number muted-num" id="r-cn-unit">$0</div></div>
        </div>
        <p class="small" id="r-verdict" style="font-weight:700;margin:0 0 10px"></p>
        <div class="result-grid" role="table" aria-label="Cost breakdown">
          <div class="rg-head" role="row"><span role="columnheader"></span><span role="columnheader">India</span><span role="columnheader">China</span></div>
          <div role="row"><span role="rowheader">Factory value (FOB)</span><span id="r-in-fob"></span><span id="r-cn-fob"></span></div>
          <div role="row"><span role="rowheader">Freight</span><span id="r-in-freight"></span><span id="r-cn-freight"></span></div>
          <div role="row"><span role="rowheader">Insurance</span><span id="r-in-ins"></span><span id="r-cn-ins"></span></div>
          <div role="row"><span role="rowheader">US duty rate</span><span id="r-in-rate"></span><span id="r-cn-rate"></span></div>
          <div role="row"><span role="rowheader">US duty</span><span id="r-in-duty"></span><span id="r-cn-duty"></span></div>
          <div role="row"><span role="rowheader">MPF (customs fee)</span><span id="r-in-mpf"></span><span id="r-cn-mpf"></span></div>
          <div role="row"><span role="rowheader">HMF (sea only)</span><span id="r-in-hmf"></span><span id="r-cn-hmf"></span></div>
          <div role="row"><span role="rowheader">Broker + inland</span><span id="r-in-broker"></span><span id="r-cn-broker"></span></div>
          <div role="row"><span role="rowheader">Sourcing fee</span><span id="r-in-fee"></span><span>not included</span></div>
          <div class="rg-total" role="row"><span role="rowheader">Total landed</span><span id="r-in-total"></span><span id="r-cn-total"></span></div>
        </div>
        <a class="btn btn-primary" style="width:100%;margin-top:14px" href="{{ route('register') }}">{{ cms('calculator.cta') }}</a>
        <p class="hint" style="margin-top:10px">{{ cms('calculator.disclaimer') }}</p>
      </div>
    </div>
  </div>
</div>
<script type="application/json" id="calc-settings">@json($settings)</script>
@push('scripts')<script src="{{ asset('js/calculator.js') }}?v=4"></script>@endpush
@endsection
