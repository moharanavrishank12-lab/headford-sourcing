@extends('layouts.site')
@section('title', 'Order ' . $order->order_number)
@section('content')
<div class="container">
  <div class="page-head">
    <div><a class="small" href="{{ route('dashboard') }}">&larr; Dashboard</a><h1>{{ $order->product_name }}</h1><p class="muted" style="margin:6px 0 0">Order {{ $order->order_number }} &middot; {{ number_format($order->quantity) }} units</p></div>
    <span class="badge {{ $order->status === 'delivered' ? 'badge-ok' : 'badge-orange' }}">{{ $order->statusLabel() }}</span>
  </div>
  <div class="grid grid-2" style="align-items:start">
    <div class="card"><h3 style="margin-bottom:16px">Progress</h3>@include('partials.order-timeline')</div>
    <div class="grid">
      <div class="card">
        <h3>Details</h3>
        <dl class="kv">
          @if ($order->fob_total_usd)<dt>Factory value</dt><dd>${{ number_format($order->fob_total_usd, 2) }} (pay the factory directly)</dd>@endif
          @if ($order->estimated_landed_total_usd)<dt>Estimated landed total</dt><dd>${{ number_format($order->estimated_landed_total_usd) }}</dd>@endif
          @if ($order->service_fee_usd)<dt>Our fee</dt><dd>${{ number_format($order->service_fee_usd, 2) }} &middot; {{ \App\Models\Order::FEE[$order->fee_status] ?? $order->fee_status }}</dd>@endif
          @if ($order->quote?->supplier)<dt>Factory</dt><dd>{{ $order->quote->supplier->displayName() }}</dd>@endif
          <dt>Inspection</dt><dd>{{ $order->inspection_result ? strtoupper($order->inspection_result) : 'Not yet' }}</dd>
          <dt>Shipping</dt><dd>{{ $order->shipping_mode ? ucfirst($order->shipping_mode) . ' freight' : 'To be decided' }}</dd>
          @if ($order->tracking_ref)<dt>Tracking / B/L</dt><dd>{{ $order->tracking_ref }}</dd>@endif
          <dt>Expected arrival</dt><dd>{{ $order->eta?->format('M j, Y') ?? 'Shared after shipping' }}</dd>
        </dl>
      </div>
      <div class="card">
        <h3>Updates from our team</h3>
        @forelse ($order->events as $e)
          <div style="padding:10px 0;border-bottom:1px dashed var(--line)">
            <div class="small"><b>{{ \App\Models\Order::STAGES[$e->status] ?? $e->status }}</b> &middot; {{ $e->created_at->format('M j, Y g:i A') }} UTC</div>
            @if ($e->note)<div style="white-space:pre-line">{{ $e->note }}</div>@endif
          </div>
        @empty
          <p class="muted">No updates yet.</p>
        @endforelse
      </div>
      <p class="note note-blue small" style="margin:0">Pay the factory only to the company bank account we confirm in writing. If anyone asks you to change bank details, call us first. We never ask you to pay goods money to us or to a personal account.</p>
    </div>
  </div>
</div>
@endsection
