@extends('layouts.vendor')
@section('title', 'My quotes')
@section('content')
<div class="page-head"><h1>My quotes</h1></div>
<div class="table-wrap"><table>
  <thead><tr><th>Request</th><th class="num">Qty</th><th class="num">Your price</th><th class="num">Days</th><th>Status</th><th>Sent</th></tr></thead>
  <tbody>
  @forelse ($quotes as $q)
    <tr><td><b>{{ $q->rfq->product_name }}</b><br><span class="small muted">{{ $q->rfq->reference }}</span>@if ($q->flagged)<br><span class="badge badge-warn">Contact details removed</span>@endif</td><td class="num">{{ number_format($q->rfq->quantity) }}</td><td class="num">{{ $q->price_currency === 'INR' ? '₹' . number_format($q->price_original, 2) : '$' . number_format($q->unit_price_usd, 4) }}</td><td class="num">{{ $q->lead_time_days }}</td><td>@include('vendor.quote-status')</td><td>{{ $q->created_at->format('d M Y') }}</td></tr>
  @empty
    <tr><td colspan="6" class="muted">No quotes yet. Open Buyer requests to send your first one.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $quotes->links('partials.pager') }}
@endsection
