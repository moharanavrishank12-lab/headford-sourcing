@extends('layouts.vendor')
@section('title', 'My products')
@section('content')
<div class="page-head"><h1>My products</h1><a class="btn btn-primary btn-sm" href="{{ route('vendor.products.create') }}">Add product</a></div>
@if ($products->isEmpty())
  <div class="empty"><h3>Add your first product</h3><p class="muted">Products appear in the public catalogue{{ $supplier->approval === 'approved' ? '' : ' after approval' }}. Buyers click "Get quote" and the requirement comes to you.</p><a class="btn btn-primary" href="{{ route('vendor.products.create') }}">Add product</a></div>
@else
  <div class="table-wrap"><table>
    <thead><tr><th>Product</th><th>Category</th><th class="num">Price</th><th class="num">MOQ</th><th>Shown</th><th></th></tr></thead>
    <tbody>
    @foreach ($products as $p)
      <tr>
        <td style="display:flex;gap:12px;align-items:center">@if ($p->image_path)<img src="{{ asset('uploads/' . $p->image_path) }}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px">@endif<b>{{ $p->name }}</b></td>
        <td>{{ $p->category?->name }}</td><td class="num">{{ $p->priceLabel() }}</td><td class="num">{{ $p->moq ? number_format($p->moq) . ' ' . $p->unit : '-' }}</td>
        <td>@if ($p->flagged)<span class="badge badge-warn">Hidden: remove contact details</span>@elseif ($p->is_active)<span class="badge badge-ok">Active</span>@else<span class="badge badge-grey">Hidden</span>@endif</td>
        <td style="white-space:nowrap"><a class="btn btn-ghost btn-sm" href="{{ route('vendor.products.edit', $p) }}">Edit</a>
          <form method="post" action="{{ route('vendor.products.delete', $p) }}" style="display:inline" data-confirm="Delete {{ $p->name }}?">@csrf @method('delete')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
@endif
@endsection
