@extends('layouts.vendor')
@section('title', 'Buyer requests')
@section('content')
<div class="page-head"><div><h1>Buyer requests</h1><p class="muted" style="margin:6px 0 0">Real requests from US brands{{ $supplier->category ? ' in ' . $supplier->category->name : '' }}. Buyer names stay private until an order is placed.</p></div></div>
@if (! $leads)
  <div class="empty"><h3>Available after approval</h3><p class="muted">Once our team approves your factory, matching buyer requests appear here.</p></div>
@elseif ($leads->isEmpty())
  <div class="empty"><h3>No open requests right now</h3><p class="muted">New ones appear as soon as buyers send them. Keep your products updated.</p></div>
@else
  <div class="table-wrap"><table>
    <thead><tr><th>Product</th><th class="num">Quantity</th><th>Needed by</th><th>Posted</th><th></th></tr></thead>
    <tbody>
    @foreach ($leads as $l)
      <tr>
        <td><b>{{ $l->product_name }}</b><br><span class="small muted">{{ \Illuminate\Support\Str::limit(\App\Services\ContactGuard::mask($l->description), 80) }}</span></td>
        <td class="num">{{ number_format($l->quantity) }} {{ $l->unit }}</td>
        <td>{{ $l->needed_by?->format('d M Y') ?? 'Flexible' }}</td><td>{{ $l->created_at->format('d M') }}</td>
        <td>@if (in_array($l->id, $myQuoteRfqIds))<a class="btn btn-ghost btn-sm" href="{{ route('vendor.lead', $l) }}">Quoted ✓</a>@else<a class="btn btn-primary btn-sm" href="{{ route('vendor.lead', $l) }}">Send quote</a>@endif</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  {{ $leads->links('partials.pager') }}
@endif
@endsection
