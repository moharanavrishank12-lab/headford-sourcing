@extends('layouts.vendor')
@section('title', 'Overview')
@section('content')
<div class="page-head"><div><h1>Welcome, {{ auth()->user()->name }}</h1><p class="muted" style="margin:6px 0 0">{{ $supplier->name }} &middot; {{ collect([$supplier->city, $supplier->state])->filter()->join(', ') }}</p></div>
  <div class="btn-row"><a class="btn btn-ghost btn-sm" href="{{ route('vendor.products.create') }}">Add product</a><a class="btn btn-primary btn-sm" href="{{ route('vendor.leads') }}">See buyer requests</a></div></div>
<div class="grid grid-4" style="margin-bottom:28px">
  @foreach ($stats as $label => $val)<div class="stat"><div class="val">{{ $val }}</div><div class="lbl">{{ $label }}</div></div>@endforeach
</div>
<div class="grid grid-2" style="align-items:start">
  <div>
    <h2 style="font-size:1.2rem">New buyer requests</h2>
    @if ($supplier->approval !== 'approved')
      <div class="empty"><p class="muted" style="margin:0">Buyer requests appear here after our team verifies your documents and visits your factory.</p></div>
    @else
      <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th class="num">Qty</th><th>Posted</th><th></th></tr></thead>
        <tbody>
        @forelse ($leads as $l)
          <tr><td><b>{{ $l->product_name }}</b><br><span class="small muted">{{ $l->category?->name }}</span></td><td class="num">{{ number_format($l->quantity) }} {{ $l->unit }}</td><td>{{ $l->created_at->format('d M') }}</td><td><a class="btn btn-ghost btn-sm" href="{{ route('vendor.lead', $l) }}">Quote</a></td></tr>
        @empty
          <tr><td colspan="4" class="muted">No open requests in your category right now.</td></tr>
        @endforelse
        </tbody>
      </table></div>
    @endif
  </div>
  <div>
    <h2 style="font-size:1.2rem">My latest quotes</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Request</th><th class="num">Price</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($recentQuotes as $q)
        <tr><td>{{ $q->rfq->product_name }}</td><td class="num">{{ $q->price_currency === 'INR' ? '₹' . number_format($q->price_original, 2) : '$' . number_format($q->unit_price_usd, 2) }}</td><td>@include('vendor.quote-status')</td></tr>
      @empty
        <tr><td colspan="3" class="muted">No quotes yet.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
</div>
@endsection
