@extends('layouts.admin')
@section('title', 'Activity log')
@section('content')
<div class="page-head"><div><h1>Activity log</h1><p class="muted" style="margin:6px 0 0">Logins, failed logins and every important change, with time and IP address.</p></div>
  <form method="get"><select name="action" data-autosubmit aria-label="Filter by action"><option value="">All actions</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ str_replace('_', ' ', $a) }}</option>@endforeach</select></form>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
  <tbody>
  @forelse ($logs as $l)
    <tr>
      <td style="white-space:nowrap">{{ $l->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
      <td>{{ $l->user?->name ?? '-' }}@if ($l->user)<br><span class="small muted">{{ $l->user->role }}</span>@endif</td>
      <td><span class="badge {{ str_contains($l->action, 'failed') ? 'badge-bad' : (str_starts_with($l->action, 'login') ? 'badge-blue' : 'badge-grey') }}">{{ str_replace('_', ' ', $l->action) }}</span></td>
      <td class="small">{{ $l->details }}</td><td class="small">{{ $l->ip }}</td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Nothing logged yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $logs->links('partials.pager') }}
@endsection
