@extends('layouts.site')
@section('title', $rfq->reference)
@section('content')
<div class="container">
  <div class="page-head">
    <div><a class="small" href="{{ route('dashboard') }}">&larr; Dashboard</a><h1>{{ $rfq->product_name }}</h1><p class="muted" style="margin:6px 0 0">{{ $rfq->reference }} &middot; sent {{ $rfq->created_at->format('M j, Y') }}</p></div>
    @include('partials.rfq-status', ['rfq' => $rfq])
  </div>
  <div class="grid split-2-1">
    <div>
      <h2 style="font-size:1.3rem">Quotes</h2>
      @if ($rfq->status === 'cancelled')
        <div class="empty"><h3>Request cancelled</h3><p class="muted">Send a new request any time.</p></div>
      @elseif ($rfq->visibleQuotes->isEmpty())
        <div class="empty"><h3>Our team is contacting factories</h3><p class="muted">Quotes appear here, usually within 3-5 business days.</p></div>
      @else
        <div class="grid">
          @foreach ($rfq->visibleQuotes as $q)
            <div class="card" style="{{ $q->status === 'accepted' ? 'border-color:var(--ok);border-width:2px' : '' }}">
              <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                <h3>{{ $q->option_label }}</h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                  @if ($q->supplier)@include('partials.verify-badge', ['supplier' => $q->supplier])@endif
                  @if ($q->status === 'accepted')<span class="badge badge-ok">Accepted</span>@elseif ($q->status === 'rejected')<span class="badge badge-grey">Not selected</span>@endif
                </div>
              </div>
              <dl class="kv" style="margin:10px 0">
                <dt>Landed in US</dt><dd><b>${{ number_format($q->landed_cost_per_unit_usd, 2) }}</b> per {{ rtrim($rfq->unit, 's') }} (estimate incl. duty, freight, customs fees and our fee)</dd>
                <dt>Factory price</dt><dd>${{ number_format($q->unit_price_usd, 2) }} per {{ rtrim($rfq->unit, 's') }} FOB India</dd>
                @if ($q->moq)<dt>Minimum order</dt><dd>{{ number_format($q->moq) }}</dd>@endif
                @if ($q->lead_time_days)<dt>Production time</dt><dd>{{ $q->lead_time_days }} days after sample approval</dd>@endif
                @if ($q->sample_cost_usd)<dt>Sample</dt><dd>${{ number_format($q->sample_cost_usd, 2) }} + courier</dd>@endif
                @if ($q->service_fee_usd)<dt>Our fee</dt><dd>${{ number_format($q->service_fee_usd, 2) }} for this order</dd>@endif
                @if ($q->supplier)<dt>Factory</dt><dd>{{ $q->supplier->displayName() }}</dd>@endif
              </dl>
              @if ($q->notes)<p class="small" style="white-space:pre-line">{{ $q->notes }}</p>@endif
              @if ($q->status === 'sent' && ! $rfq->order)
                <form method="post" action="{{ route('quotes.accept', $q) }}" class="confirm-form">
                  @csrf
                  <label class="check check-terms"><input type="checkbox" name="confirm" value="1" required> I accept this quote and the <a href="{{ route('legal', 'terms') }}" target="_blank">Buyer terms</a></label>
                  <button class="btn btn-primary btn-sm" type="submit">Accept {{ $q->option_label }}</button>
                </form>
              @endif
            </div>
          @endforeach
        </div>
      @endif
      @if ($rfq->order)
        <p style="margin-top:16px"><a class="btn btn-dark" href="{{ route('orders.show', $rfq->order) }}">Track order {{ $rfq->order->order_number }}</a></p>
      @elseif (! in_array($rfq->status, ['cancelled', 'closed', 'accepted']))
        <form method="post" action="{{ route('rfqs.cancel', $rfq) }}" style="margin-top:20px">@csrf<label class="check small"><input type="checkbox" name="sure" value="1" required> Yes, cancel this request</label><button class="btn btn-ghost btn-sm" type="submit" style="margin-top:8px">Cancel request</button></form>
      @endif
    </div>
    <aside class="card">
      <h3>Your request</h3>
      <dl class="kv" style="grid-template-columns:1fr">
        <dt>Category</dt><dd>{{ $rfq->category?->name }}</dd>
        <dt>Quantity</dt><dd>{{ number_format($rfq->quantity) }} {{ $rfq->unit }}</dd>
        @if ($rfq->target_price_usd)<dt>Target landed price</dt><dd>${{ number_format($rfq->target_price_usd, 2) }} (private)</dd>@endif
        @if ($rfq->needed_by)<dt>Needed by</dt><dd>{{ $rfq->needed_by->format('M j, Y') }}</dd>@endif
        <dt>Specification</dt><dd style="white-space:pre-line">{{ $rfq->description }}</dd>
        @if ($rfq->reference_link)<dt>Reference</dt><dd><a href="{{ $rfq->reference_link }}" target="_blank" rel="noopener nofollow">Open link</a></dd>@endif
      </dl>
      @if ($rfq->image_path)<img src="{{ asset('uploads/' . $rfq->image_path) }}" alt="Reference photo" style="border-radius:10px;margin-top:12px">@endif
    </aside>
  </div>
</div>
@endsection
