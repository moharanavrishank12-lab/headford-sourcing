@extends('layouts.vendor')
@section('title', $rfq->product_name)
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('vendor.leads') }}">&larr; Buyer requests</a><h1>{{ $rfq->product_name }}</h1><p class="muted" style="margin:6px 0 0">{{ $rfq->reference }} &middot; posted {{ $rfq->created_at->format('d M Y') }}</p></div></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card">
    <h3>What the buyer needs</h3>
    <dl class="kv">
      <dt>Category</dt><dd>{{ $rfq->category?->name }}</dd>
      <dt>Quantity</dt><dd>{{ number_format($rfq->quantity) }} {{ $rfq->unit }}</dd>
      <dt>Needed by</dt><dd>{{ $rfq->needed_by?->format('d M Y') ?? 'Flexible' }} (in the US warehouse)</dd>
      <dt>Specification</dt><dd style="white-space:pre-line">{{ $description }}</dd>
    </dl>
    @if ($rfq->image_path)<img src="{{ asset('uploads/' . $rfq->image_path) }}" alt="Reference photo" style="max-width:300px;border-radius:10px;margin-top:12px">@endif
    @if ($rfq->category?->compliance_note)<p class="note small" style="margin-top:14px"><b>For the US:</b> {{ $rfq->category->compliance_note }}</p>@endif
  </div>
  @if ($myQuote && $myQuote->status !== 'pending_review')
    <div class="card"><h3>Your quote</h3><p>{{ $myQuote->price_currency === 'INR' ? '₹' . number_format($myQuote->price_original, 2) : '$' . number_format($myQuote->unit_price_usd, 4) }} per unit &middot; @include('vendor.quote-status', ['q' => $myQuote])</p><p class="muted small">Reviewed quotes cannot be changed.</p></div>
  @else
    <form method="post" action="{{ route('vendor.quote', $rfq) }}" class="card form">
      @csrf
      <h3>{{ $myQuote ? 'Update your quote' : 'Send your quote' }}</h3>
      <div class="form-row">
        <div><label for="price_original">Price per {{ rtrim($rfq->unit, 's') }} (FOB, ex-factory packed)</label><input id="price_original" name="price_original" type="number" step="0.01" min="0" required value="{{ old('price_original', $myQuote?->price_original) }}"></div>
        <div><label for="price_currency">Currency</label><select id="price_currency" name="price_currency"><option value="INR" @selected(old('price_currency', $myQuote?->price_currency) === 'INR')>INR (₹)</option><option value="USD" @selected(old('price_currency', $myQuote?->price_currency) === 'USD')>USD ($)</option></select><div class="hint">INR is converted at ₹{{ number_format($usdInr, 2) }} = $1.</div></div>
      </div>
      <div class="form-row">
        <div><label for="moq">Your MOQ</label><input id="moq" name="moq" type="number" min="1" value="{{ old('moq', $myQuote?->moq) }}"></div>
        <div><label for="lead_time_days">Production days</label><input id="lead_time_days" name="lead_time_days" type="number" min="1" required value="{{ old('lead_time_days', $myQuote?->lead_time_days) }}"></div>
      </div>
      <div><label for="sample_cost_usd">Sample cost (USD, without courier)</label><input id="sample_cost_usd" name="sample_cost_usd" type="number" step="0.01" min="0" value="{{ old('sample_cost_usd', $myQuote?->sample_cost_usd) }}"></div>
      <div><label for="notes">Details for the buyer</label><textarea id="notes" name="notes" placeholder="Material, finish, packing, carton size, payment terms">{{ old('notes', $myQuote?->notes) }}</textarea><div class="hint">No phone numbers, emails or websites: they are removed automatically.</div></div>
      <button class="btn btn-primary" type="submit">{{ $myQuote ? 'Update quote' : 'Submit quote' }}</button>
      <p class="hint" style="margin:0">Our team checks every quote before the buyer sees it.</p>
    </form>
  @endif
</div>
@endsection
