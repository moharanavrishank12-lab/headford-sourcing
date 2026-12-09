@extends('layouts.admin')
@section('title', 'Factories')
@section('content')
<div class="page-head"><h1>Factories</h1>
  <div class="btn-row"><form method="get"><input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or GSTIN" aria-label="Search factories"></form><a class="btn btn-primary btn-sm" href="{{ route('admin.suppliers.create') }}">Add factory</a></div>
</div>
<div class="btn-row" style="margin-bottom:12px"><a class="btn btn-sm {{ request('approval') ? 'btn-ghost' : 'btn-blue' }}" href="{{ route('admin.suppliers') }}">All</a><a class="btn btn-sm {{ request('approval') === 'pending' ? 'btn-blue' : 'btn-ghost' }}" href="{{ route('admin.suppliers', ['approval' => 'pending']) }}">Waiting approval</a></div>
<p class="note small">Approve only after: GSTIN checked on the GST portal, bank account in the company name, and a field visit report. The Verified badge needs a field score of 7+.</p>
<div class="table-wrap"><table>
  <thead><tr><th>Factory</th><th>Buyers see</th><th>Location</th><th>Documents</th><th>Field visit</th><th>Approval</th><th class="num">Products</th><th></th></tr></thead>
  <tbody>
  @forelse ($suppliers as $s)
    <tr>
      <td><b>{{ $s->name }}</b><br><span class="small muted">{{ $s->gstin ?: 'no GSTIN' }}{{ $s->iec ? ' · IEC ' . $s->iec : '' }}@if ($s->signup_source)<br>came from: {{ $s->signup_source }}@endif</span></td>
      <td class="small">{{ $s->displayName() }}</td>
      <td>{{ collect([$s->city, $s->state])->filter()->join(', ') }}</td>
      <td><span class="badge {{ ['verified' => 'badge-ok', 'pending' => 'badge-warn', 'rejected' => 'badge-bad'][$s->docs_status] ?? 'badge-grey' }}">{{ $s->docsLabel() }}</span></td>
      <td>@include('partials.verify-badge', ['supplier' => $s])@if ($s->visited_on)<br><span class="small">{{ $s->visited_on->format('d M Y') }}</span>@endif</td>
      <td><span class="badge {{ ['approved' => 'badge-ok', 'pending' => 'badge-warn', 'rejected' => 'badge-bad'][$s->approval] ?? 'badge-grey' }}">{{ ucfirst($s->approval) }}</span>@if ($s->users_count)<br><span class="small">has login</span>@endif</td>
      <td class="num">{{ $s->products_count }}</td>
      <td style="white-space:nowrap">
        @if ($s->approval !== 'approved')<form method="post" action="{{ route('admin.suppliers.approval', $s) }}" style="display:inline">@csrf<input type="hidden" name="approval" value="approved"><button class="btn btn-primary btn-sm" type="submit">Approve</button></form>@endif
        @if ($s->approval === 'pending')<form method="post" action="{{ route('admin.suppliers.approval', $s) }}" style="display:inline" data-confirm="Reject {{ $s->name }}?">@csrf<input type="hidden" name="approval" value="rejected"><button class="btn btn-ghost btn-sm" type="submit">Reject</button></form>@endif
        <a class="btn btn-ghost btn-sm" href="{{ route('admin.suppliers.edit', $s) }}">Edit</a>
        <form method="post" action="{{ route('admin.suppliers.delete', $s) }}" style="display:inline" data-confirm="Delete {{ $s->name }}? Its logins will be paused.">@csrf @method('delete')<button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
      </td>
    </tr>
  @empty
    <tr><td colspan="8" class="muted">No factories yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $suppliers->links('partials.pager') }}
@endsection
