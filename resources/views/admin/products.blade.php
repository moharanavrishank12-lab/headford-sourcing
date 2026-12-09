@extends('layouts.admin')
@section('title', 'Product review')
@section('content')
<div class="page-head"><div><h1>Product review</h1><p class="muted" style="margin:6px 0 0">Products hidden because their text had a phone number, email, website or chat ID. Also look at photos: turn off any that show a factory name, phone number or watermark.</p></div>
  <div class="btn-row"><a class="btn btn-sm {{ request()->boolean('flagged', true) ? 'btn-blue' : 'btn-ghost' }}" href="{{ route('admin.products') }}">Hidden only</a><a class="btn btn-sm {{ request()->boolean('flagged', true) ? 'btn-ghost' : 'btn-blue' }}" href="{{ route('admin.products', ['flagged' => 0]) }}">All products</a></div></div>
<div class="table-wrap"><table>
  <thead><tr><th>Product</th><th>Factory</th><th>Text</th><th>Status</th><th></th></tr></thead>
  <tbody>
  @forelse ($products as $p)
    <tr>
      <td style="display:flex;gap:10px;align-items:center">@if ($p->image_path)<a href="{{ asset('uploads/' . $p->image_path) }}" target="_blank" rel="noopener"><img src="{{ asset('uploads/' . $p->image_path) }}" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:8px"></a>@endif<div><b>{{ $p->name }}</b><br><span class="small muted">{{ $p->category?->name }} &middot; {{ $p->priceLabel() }}</span></div></td>
      <td>{{ $p->supplier?->name }}</td>
      <td class="small" style="max-width:380px">{{ \Illuminate\Support\Str::limit($p->description, 160) }}</td>
      <td>@if ($p->flagged)<span class="badge badge-warn">Hidden: contact details</span>@elseif ($p->is_active)<span class="badge badge-ok">Live</span>@else<span class="badge badge-grey">Off</span>@endif</td>
      <td style="white-space:nowrap">
        @if ($p->flagged)<form method="post" action="{{ route('admin.products.moderate', $p) }}" style="display:inline">@csrf<input type="hidden" name="action" value="clear"><button class="btn btn-primary btn-sm" type="submit">Mark clean</button></form>@endif
        @if ($p->is_active)<form method="post" action="{{ route('admin.products.moderate', $p) }}" style="display:inline">@csrf<input type="hidden" name="action" value="hide"><button class="btn btn-ghost btn-sm" type="submit">Turn off</button></form>@endif
      </td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Nothing to review.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $products->links('partials.pager') }}
@endsection
