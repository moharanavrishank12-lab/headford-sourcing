@extends('layouts.admin')
@section('title', 'People')
@section('content')
<div class="page-head"><h1>People</h1></div>
<div class="table-wrap"><table>
  <thead><tr><th>Name</th><th>Business</th><th>Contact</th><th>Location</th><th>Type</th><th class="num">Req.</th><th class="num">Orders</th><th>Joined</th><th></th></tr></thead>
  <tbody>
  @foreach ($users as $u)
    <tr>
      <td><b>{{ $u->name }}</b> @if ($u->isAdmin())<span class="badge badge-blue">Admin</span>@endif @unless ($u->is_active)<span class="badge badge-bad">Paused</span>@endunless</td>
      <td>{{ $u->company ?: '-' }}</td><td class="small">{{ $u->email }}<br>{{ $u->phone }}</td><td>{{ collect([$u->state, $u->country])->filter()->join(', ') ?: '-' }}</td><td><span class="badge {{ ['admin' => 'badge-blue', 'vendor' => 'badge-orange'][$u->role] ?? 'badge-grey' }}">{{ ['admin' => 'Admin', 'vendor' => 'Factory', 'buyer' => 'Buyer'][$u->role] ?? $u->role }}</span></td>
      <td class="num">{{ $u->rfqs_count }}</td><td class="num">{{ $u->orders_count }}</td><td>{{ $u->created_at->format('d M Y') }}</td>
      <td>@if ($u->id !== auth()->id())<form method="post" action="{{ route('admin.users.toggle', $u) }}" data-confirm="{{ $u->is_active ? 'Pause' : 'Re-activate' }} {{ $u->name }}?">@csrf<button class="btn btn-ghost btn-sm" type="submit">{{ $u->is_active ? 'Pause' : 'Activate' }}</button></form>@endif</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
{{ $users->links('partials.pager') }}
@endsection
