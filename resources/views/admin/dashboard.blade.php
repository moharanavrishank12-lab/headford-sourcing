@extends('layouts.admin')
@section('title', 'Overview')
@section('content')
<div class="page-head"><h1>Overview</h1><a class="btn btn-primary btn-sm" href="{{ route('admin.rfqs', ['status' => 'new']) }}">Handle new requests</a></div>
<div class="grid grid-3" style="margin-bottom:28px">
  @foreach ($stats as $label => $val)
    <div class="stat"><div class="val">{{ $val }}</div><div class="lbl">{{ $label }}</div></div>
  @endforeach
</div>
<div class="grid grid-2" style="align-items:start">
  <div>
    <h2 style="font-size:1.2rem">Latest buyer requests</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Ref</th><th>Product</th><th>Buyer</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($latestRfqs as $rfq)
        <tr><td><a href="{{ route('admin.rfq', $rfq) }}"><b>{{ $rfq->reference }}</b></a></td><td>{{ $rfq->product_name }}</td><td>{{ $rfq->user->company ?: $rfq->user->name }}</td><td>@include('partials.rfq-status')</td></tr>
      @empty
        <tr><td colspan="4" class="muted">No requests yet.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
  <div>
    <h2 style="font-size:1.2rem">Active orders</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Order</th><th>Product</th><th>Status</th><th>ETA</th></tr></thead>
      <tbody>
      @forelse ($activeOrders as $o)
        <tr><td><a href="{{ route('admin.order', $o) }}"><b>{{ $o->order_number }}</b></a></td><td>{{ $o->product_name }}</td><td><span class="badge badge-orange">{{ $o->statusLabel() }}</span></td><td>{{ $o->eta?->format('d M') ?? '-' }}</td></tr>
      @empty
        <tr><td colspan="4" class="muted">No active orders.</td></tr>
      @endforelse
      </tbody>
    </table></div>
  </div>
</div>
@endsection
