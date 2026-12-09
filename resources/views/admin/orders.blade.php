@extends('layouts.admin')
@section('title', 'Orders')
@section('content')
<div class="page-head"><h1>Orders</h1><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders', ['overdue' => 1]) }}">Weekly update overdue</a>
  <form method="get"><select name="status" data-autosubmit aria-label="Filter by status"><option value="">All stages</option>@foreach (\App\Models\Order::STAGES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>Order</th><th>Product</th><th>Buyer</th><th class="num">Qty</th><th>Stage</th><th>ETA</th><th>Last buyer update</th></tr></thead>
  <tbody>
  @forelse ($orders as $o)
    <tr>
      <td><a href="{{ route('admin.order', $o) }}"><b>{{ $o->order_number }}</b></a></td><td>{{ $o->product_name }}</td>
      <td>{{ $o->user->company ?: $o->user->name }}</td><td class="num">{{ number_format($o->quantity) }}</td>
      <td><span class="badge {{ $o->status === 'delivered' ? 'badge-ok' : 'badge-orange' }}">{{ $o->statusLabel() }}</span></td>
      <td>{{ $o->eta?->format('d M Y') ?? '-' }}</td><td>{{ $o->last_update_at?->diffForHumans() ?? 'never' }} @if ($o->updateOverdue())<span class="badge badge-bad">overdue</span>@endif</td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted">No orders yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $orders->links('partials.pager') }}
@endsection
