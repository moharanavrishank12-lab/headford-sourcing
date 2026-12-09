@extends('layouts.admin')
@section('title', 'Rates and settings')
@section('content')
<div class="page-head"><h1>Rates and settings</h1></div>
<form method="post" action="{{ route('admin.settings.save') }}" class="card form" style="max-width:920px">
  @csrf
  <h3>US tariffs (check monthly)</h3>
  <div class="form-row">
    <div><label for="india_extra_tariff">Extra tariff on goods of India (%)</label><input id="india_extra_tariff" name="india_extra_tariff" type="number" step="0.01" min="0" required value="{{ $values['india_extra_tariff'] }}"><div class="hint">On top of the base HTS rate.</div></div>
    <div><label for="china_extra_tariff">Extra tariff on goods of China (%)</label><input id="china_extra_tariff" name="china_extra_tariff" type="number" step="0.01" min="0" required value="{{ $values['china_extra_tariff'] }}"><div class="hint">Old list duties are set per category.</div></div>
  </div>
  <div><label for="tariff_note">Tariff note shown on the website</label><textarea id="tariff_note" name="tariff_note" style="min-height:70px" required>{{ $values['tariff_note'] }}</textarea></div>
  <h3>US customs fees</h3>
  <div class="form-row-3">
    <div><label for="mpf_rate">MPF rate (%)</label><input id="mpf_rate" name="mpf_rate" type="number" step="0.0001" min="0" required value="{{ $values['mpf_rate'] }}"></div>
    <div><label for="mpf_min">MPF minimum ($)</label><input id="mpf_min" name="mpf_min" type="number" step="0.01" min="0" required value="{{ $values['mpf_min'] }}"></div>
    <div><label for="mpf_max">MPF maximum ($)</label><input id="mpf_max" name="mpf_max" type="number" step="0.01" min="0" required value="{{ $values['mpf_max'] }}"></div>
  </div>
  <p class="hint" style="margin-top:-8px">MPF limits change every 1 October (US fiscal year).</p>
  <div class="form-row-3">
    <div><label for="hmf_rate">HMF rate, sea (%)</label><input id="hmf_rate" name="hmf_rate" type="number" step="0.001" min="0" required value="{{ $values['hmf_rate'] }}"></div>
    <div><label for="broker_fee">Customs broker per entry ($)</label><input id="broker_fee" name="broker_fee" type="number" step="1" min="0" required value="{{ $values['broker_fee'] }}"></div>
    <div><label for="usd_inr">1 USD = ₹</label><input id="usd_inr" name="usd_inr" type="number" step="0.01" min="1" required value="{{ $values['usd_inr'] }}"><div class="hint">Converts factory quotes in INR.</div></div>
  </div>
  <div class="form-row">
    <div><label for="freight_rate">Freight estimate (% of factory value)</label><input id="freight_rate" name="freight_rate" type="number" step="0.1" min="0" required value="{{ $values['freight_rate'] }}"><div class="hint">Used only when no forwarder quote is entered.</div></div>
    <div><label for="insurance_rate">Cargo insurance (% of factory value)</label><input id="insurance_rate" name="insurance_rate" type="number" step="0.01" min="0" required value="{{ $values['insurance_rate'] }}"></div>
  </div>
  <h3>Our fees and profit rules</h3>
  <div class="form-row-3">
    <div><label for="service_fee_rate">Sourcing fee (% of factory value)</label><input id="service_fee_rate" name="service_fee_rate" type="number" step="0.1" min="0" required value="{{ $values['service_fee_rate'] }}"></div>
    <div><label for="min_service_fee">Minimum fee per order ($)</label><input id="min_service_fee" name="min_service_fee" type="number" step="1" min="0" required value="{{ $values['min_service_fee'] }}"></div>
    <div><label for="inspection_fee">Extra inspection ($)</label><input id="inspection_fee" name="inspection_fee" type="number" step="1" min="0" required value="{{ $values['inspection_fee'] }}"></div>
  </div>
  <div class="form-row">
    <div><label for="min_order_usd">Minimum bulk order, factory value ($)</label><input id="min_order_usd" name="min_order_usd" type="number" step="1" min="0" required value="{{ $values['min_order_usd'] }}"></div>
    <div><label for="min_margin_usd">Minimum margin per order ($)</label><input id="min_margin_usd" name="min_margin_usd" type="number" step="1" min="0" required value="{{ $values['min_margin_usd'] }}"></div>
  </div>
  <h3>Contact and brand</h3>
  <div class="form-row-3">
    <div><label for="site_name">Site name</label><input id="site_name" name="site_name" type="text" required value="{{ $values['site_name'] }}"></div>
    <div><label for="whatsapp_number">WhatsApp number</label><input id="whatsapp_number" name="whatsapp_number" type="text" value="{{ $values['whatsapp_number'] }}" placeholder="15551234567"><div class="hint">With country code. Shows a button on the site.</div></div>
    <div><label for="support_email">Support email</label><input id="support_email" name="support_email" type="email" value="{{ $values['support_email'] }}"></div>
  </div>
  <h3>Spam protection (Cloudflare Turnstile, free)</h3>
  <p class="hint" style="margin-top:-8px">Create a free widget at dash.cloudflare.com &gt; Turnstile for headfordsourcing.com, then paste both keys. Empty = off.</p>
  <div class="form-row">
    <div><label for="turnstile_site_key">Site key</label><input id="turnstile_site_key" name="turnstile_site_key" type="text" value="{{ $values['turnstile_site_key'] }}"></div>
    <div><label for="turnstile_secret">Secret key</label><input id="turnstile_secret" name="turnstile_secret" type="password" autocomplete="off" placeholder="{{ $values['turnstile_secret'] ? 'Saved. Leave empty to keep it.' : 'Not set' }}"></div>
  </div>
  @if ($values['turnstile_site_key'])<label class="check"><input type="checkbox" name="captcha_off" value="1"> Remove both keys (switch spam check off)</label>@endif
  <button class="btn btn-primary" type="submit">Save settings</button>
</form>
@endsection
