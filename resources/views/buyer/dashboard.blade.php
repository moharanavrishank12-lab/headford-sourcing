@extends('layouts.site')
@section('title', 'My dashboard')
@section('content')
<div class="container">
  <div class="page-head">
    <div><h1>Hi {{ auth()->user()->name }}</h1><p class="muted" style="margin:6px 0 0">{{ auth()->user()->company }}: your sourcing requests, quotes and orders.</p></div>
    <div class="btn-row"><a class="btn btn-ghost btn-sm" href="{{ route('account') }}">Account</a><a class="btn btn-primary" href="{{ route('rfqs.create') }}">New sourcing request</a></div>
  </div>

  <h2 style="font-size:1.3rem">Orders</h2>
  @if ($orders->isEmpty())
    <p class="muted">No orders yet. Accept a quote to start one.</p>
  @else
    <div class="table-wrap" style="margin-bottom:28px"><table>
      <thead><tr><th>Order</th><th>Product</th><th class="num">Qty</th><th>Stage</th><th>Last update</th><th>ETA</th><th></th></tr></thead>
      <tbody>
      @foreach ($orders as $o)
        <tr>
          <td><b>{{ $o->order_number }}</b></td><td>{{ $o->product_name }}</td><td class="num">{{ number_format($o->quantity) }}</td>
          <td><span class="badge {{ $o->status === 'delivered' ? 'badge-ok' : 'badge-orange' }}">{{ $o->statusLabel() }}</span></td>
          <td>{{ $o->last_update_at?->format('M j') ?? '-' }}</td>
          <td>{{ $o->eta?->format('M j, Y') ?? '-' }}</td>
          <td><a class="btn btn-ghost btn-sm" href="{{ route('orders.show', $o) }}">Track</a></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  @endif

  <h2 style="font-size:1.3rem">Sourcing requests</h2>
  @if ($rfqs->isEmpty())
    <div class="empty"><h3>Send your first sourcing request</h3><p class="muted">Tell us the product and quantity. You get factory quotes with US landed cost in 3-5 business days.</p><a class="btn btn-primary" href="{{ route('rfqs.create') }}">New sourcing request</a></div>
  @else
    <div class="table-wrap"><table>
      <thead><tr><th>Reference</th><th>Product</th><th class="num">Qty</th><th>Quotes</th><th>Status</th><th>Sent</th><th></th></tr></thead>
      <tbody>
      @foreach ($rfqs as $rfq)
        <tr>
          <td><b>{{ $rfq->reference }}</b></td><td>{{ $rfq->product_name }}<br><span class="small muted">{{ $rfq->category?->name }}</span></td>
          <td class="num">{{ number_format($rfq->quantity) }} {{ $rfq->unit }}</td><td>{{ $rfq->quotes_count }}</td>
          <td>@include('partials.rfq-status', ['rfq' => $rfq])</td><td>{{ $rfq->created_at->format('M j, Y') }}</td>
          <td><a class="btn btn-ghost btn-sm" href="{{ route('rfqs.show', $rfq) }}">Open</a></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  @endif
</div>
@endsection
