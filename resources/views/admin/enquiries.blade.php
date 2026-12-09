@extends('layouts.admin')
@section('title', 'Enquiries')
@section('content')
<div class="page-head"><h1>Call-back enquiries</h1></div>
<div class="table-wrap"><table>
  <thead><tr><th>When</th><th>Name</th><th>Email / phone</th><th>Message</th><th>Status</th></tr></thead>
  <tbody>
  @forelse ($enquiries as $e)
    <tr style="{{ $e->is_handled ? 'opacity:.6' : '' }}">
      <td>{{ $e->created_at->format('d M, h:i A') }}</td><td><b>{{ $e->name }}</b><br><span class="small">{{ $e->company }}</span></td>
      <td class="small">{{ $e->email }}<br>{{ $e->phone }}</td><td style="white-space:pre-line;max-width:420px">{{ $e->message }}</td>
      <td><form method="post" action="{{ route('admin.enquiries.toggle', $e) }}">@csrf<button class="btn btn-sm {{ $e->is_handled ? 'btn-ghost' : 'btn-primary' }}" type="submit">{{ $e->is_handled ? 'Handled' : 'Mark handled' }}</button></form></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">No enquiries yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $enquiries->links('partials.pager') }}
@endsection
