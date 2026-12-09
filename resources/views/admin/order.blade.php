@extends('layouts.admin')
@section('title', $order->order_number)
@section('content')
<div class="page-head">
  <div><a class="small" href="{{ route('admin.orders') }}">&larr; Orders</a><h1>{{ $order->product_name }}</h1><p class="muted" style="margin:6px 0 0">{{ $order->order_number }} &middot; {{ $order->user->company ?: $order->user->name }} &middot; {{ $order->user->email }}</p></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">@if ($order->updateOverdue())<span class="badge badge-bad">Weekly update overdue</span>@endif<span class="badge {{ $order->status === 'delivered' ? 'badge-ok' : 'badge-orange' }}">{{ $order->statusLabel() }}</span></div>
</div>
<div class="grid grid-2" style="align-items:start">
  <div class="grid">
    <form method="post" action="{{ route('admin.order.update', $order) }}" class="card form">
      @csrf
      <h3>Update the buyer</h3>
      <div class="form-row">
        <div><label for="status">Stage</label><select id="status" name="status">@foreach (\App\Models\Order::STAGES as $k => $v)<option value="{{ $k }}" @selected(old('status', $order->status) === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label for="fee_status">Our fee</label><select id="fee_status" name="fee_status">@foreach (\App\Models\Order::FEE as $k => $v)<option value="{{ $k }}" @selected(old('fee_status', $order->fee_status) === $k)>{{ $v }}</option>@endforeach</select></div>
      </div>
      <div><label for="note">Message to the buyer</label><textarea id="note" name="note" placeholder="What happened this week, what is next and when, anything needed from the buyer.">{{ old('note') }}</textarea><div class="hint">Shown on the buyer's tracking page. Every active order needs one update a week.</div></div>
      <div class="form-row">
        <div><label for="inspection_result">Inspection result</label><select id="inspection_result" name="inspection_result"><option value="">Not done</option><option value="pass" @selected(old('inspection_result', $order->inspection_result) === 'pass')>Pass</option><option value="fail" @selected(old('inspection_result', $order->inspection_result) === 'fail')>Fail</option></select></div>
        <div><label for="shipping_mode">Shipping</label><select id="shipping_mode" name="shipping_mode"><option value="">-</option><option value="sea" @selected(old('shipping_mode', $order->shipping_mode) === 'sea')>Sea</option><option value="air" @selected(old('shipping_mode', $order->shipping_mode) === 'air')>Air</option></select></div>
      </div>
      <div class="form-row">
        <div><label for="tracking_ref">Tracking / B/L no.</label><input id="tracking_ref" name="tracking_ref" type="text" value="{{ old('tracking_ref', $order->tracking_ref) }}"></div>
        <div><label for="eta">ETA (US)</label><input id="eta" name="eta" type="date" value="{{ old('eta', $order->eta?->format('Y-m-d')) }}"></div>
      </div>
      <p class="hint" style="margin:0">Rules: "Shipped" and later need a passed inspection and a fully paid fee.</p>
      <button class="btn btn-primary" type="submit">Save update</button>
    </form>
    <div class="card">
      <h3>Money</h3>
      <dl class="kv">
        @if ($order->quote)<dt>Factory price</dt><dd>${{ number_format($order->quote->unit_price_usd, 4) }}/unit &middot; {{ $order->quote->supplier?->name ?? 'No factory linked' }}</dd>@endif
        <dt>Factory value</dt><dd>{{ $order->fob_total_usd ? '$' . number_format($order->fob_total_usd, 2) : '-' }} (buyer pays factory: 30% / 70%)</dd>
        <dt>Rule</dt><dd class="small">Share the factory's bank details with the buyer only after the first 50% of our fee is paid, in writing from our domain. Confirm the factory's bank account by phone before sharing; never accept bank changes by email.</dd>
        <dt>Est. landed total</dt><dd>{{ $order->estimated_landed_total_usd ? '$' . number_format($order->estimated_landed_total_usd) : '-' }}</dd>
        <dt>Our fee</dt><dd>{{ $order->service_fee_usd ? '$' . number_format($order->service_fee_usd, 2) : '-' }} &middot; {{ \App\Models\Order::FEE[$order->fee_status] ?? $order->fee_status }}</dd>
      </dl>
    </div>
  </div>
  <div class="grid">
    <div class="card"><h3 style="margin-bottom:16px">Progress</h3>@include('partials.order-timeline')</div>
    <div class="card">
      <h3>History</h3>
      @forelse ($order->events as $e)
        <div style="padding:10px 0;border-bottom:1px dashed var(--line)"><div class="small"><b>{{ \App\Models\Order::STAGES[$e->status] ?? $e->status }}</b> &middot; {{ $e->created_at->format('d M Y, h:i A') }}</div>@if ($e->note)<div style="white-space:pre-line">{{ $e->note }}</div>@endif</div>
      @empty
        <p class="muted">No history.</p>
      @endforelse
    </div>
  </div>
</div>
@endsection
