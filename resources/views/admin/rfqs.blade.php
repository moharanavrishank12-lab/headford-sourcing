@extends('layouts.admin')
@section('title', 'Buyer requests')
@section('content')
<div class="page-head"><h1>Buyer requests</h1>
  <form method="get" style="display:flex;gap:8px"><select name="status" data-autosubmit aria-label="Filter by status"><option value="">All statuses</option>@foreach (\App\Models\Rfq::STATUS as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select></form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>Ref</th><th>Product</th><th>Buyer</th><th class="num">Qty</th><th>Quotes</th><th>Status</th><th>Posted</th></tr></thead>
  <tbody>
  @forelse ($rfqs as $rfq)
    <tr>
      <td><a href="{{ route('admin.rfq', $rfq) }}"><b>{{ $rfq->reference }}</b></a></td>
      <td>{{ $rfq->product_name }}<br><span class="small muted">{{ $rfq->category?->name }}</span></td>
      <td>{{ $rfq->user->company ?: $rfq->user->name }}<br><span class="small muted">{{ $rfq->user->email }}</span></td>
      <td class="num">{{ number_format($rfq->quantity) }} {{ $rfq->unit }}</td><td>{{ $rfq->quotes_count }}</td>
      <td>@include('partials.rfq-status')</td><td>{{ $rfq->created_at->format('d M Y') }}</td>
    </tr>
  @empty
    <tr><td colspan="7" class="muted">Nothing here.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $rfqs->links('partials.pager') }}
@endsection
