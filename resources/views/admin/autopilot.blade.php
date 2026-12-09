@extends('layouts.admin')
@section('title', 'Autopilot')
@section('content')
<div class="page-head"><div><h1>Autopilot</h1><p class="muted" style="margin:6px 0 0;max-width:820px">The teams' fixed daily work, done by the website itself (no AI needed). It runs every 15 minutes and does whatever is due. India time.</p></div></div>

<div class="card" style="max-width:920px;margin-bottom:18px">
  <p style="margin:0">@if ($lastTick)<span class="badge badge-ok">Running</span> last check {{ \Illuminate\Support\Carbon::parse($lastTick)->format('d M, h:i A') }} IST @else<span class="badge badge-warn">Not started yet</span> waiting for the first 15-minute check @endif
  &middot; Daily report goes to: <b>{{ $reportTo ?? 'nobody yet (add an email below)' }}</b></p>
</div>

<form method="post" action="{{ route('admin.autopilot.settings') }}" class="card form" style="max-width:920px">
  @csrf
  <label class="check"><input type="checkbox" name="autopilot_enabled" value="1" @checked($master)> <b>Autopilot on</b> (switch everything off here)</label>
  <div><label for="ops_report_email">Send the daily report and alerts to</label><input id="ops_report_email" name="ops_report_email" type="email" maxlength="150" value="{{ old('ops_report_email', $email) }}" placeholder="Empty = the support email from Rates & settings">@error('ops_report_email')<span class="error-text">{{ $message }}</span>@enderror</div>
  <div class="table-wrap"><table>
    <thead><tr><th>On</th><th>Job</th><th>Team</th><th>When (IST)</th><th>Last run</th><th></th></tr></thead>
    <tbody>
    @foreach ($jobs as $key => [$team, $what, $when])
      @php $r = $last[$key]; @endphp
      <tr>
        <td><input type="checkbox" name="job_{{ $key }}" value="1" @checked(\App\Models\Setting::get('autopilot_off_' . $key) !== '1') aria-label="{{ $key }} on"></td>
        <td><b>{{ \Illuminate\Support\Str::headline($key) }}</b><br><span class="small muted">{{ $what }}</span></td>
        <td class="small">{{ $team }}</td>
        <td class="small">{{ $when }}</td>
        <td class="small">@if ($r)<span class="badge {{ ['ok' => 'badge-ok', 'alert' => 'badge-orange', 'failed' => 'badge-bad'][$r->status] ?? 'badge-grey' }}">{{ $r->status }}</span> {{ $r->created_at->setTimezone('Asia/Kolkata')->format('d M h:i A') }}<br><a href="{{ route('admin.autopilot.show', $r) }}">{{ \Illuminate\Support\Str::limit($r->headline, 70) }}</a>@else never @endif</td>
        <td><button class="btn btn-ghost btn-sm" type="submit" form="run-{{ $key }}">Run now</button></td>
      </tr>
    @endforeach
      <tr><td><input type="checkbox" name="enquiry_autoreply" value="1" @checked($enquiryAck) aria-label="auto-reply on"></td><td><b>Contact form auto-reply</b><br><span class="small muted">Instant "we got your message" email to anyone who writes in. Text: Page texts &rsaquo; Emails.</span></td><td class="small">Sales</td><td class="small">instantly</td><td></td><td></td></tr>
    </tbody>
  </table></div>
  <div><button class="btn btn-primary" type="submit">Save</button></div>
</form>
@foreach ($jobs as $key => $j)
  <form method="post" action="{{ route('admin.autopilot.run', $key) }}" id="run-{{ $key }}">@csrf</form>
@endforeach

<h2 style="margin-top:28px">History</h2>
<div class="table-wrap" style="max-width:920px"><table>
  <thead><tr><th>When (IST)</th><th>Job</th><th>Result</th></tr></thead>
  <tbody>
  @forelse ($runs as $r)
    <tr><td class="small">{{ $r->created_at->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td><td>{{ \Illuminate\Support\Str::headline($r->job) }}</td><td><span class="badge {{ ['ok' => 'badge-ok', 'alert' => 'badge-orange', 'failed' => 'badge-bad'][$r->status] ?? 'badge-grey' }}">{{ $r->status }}</span> <a href="{{ route('admin.autopilot.show', $r) }}">{{ \Illuminate\Support\Str::limit($r->headline, 90) }}</a></td></tr>
  @empty
    <tr><td colspan="3" class="muted">Nothing has run yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $runs->links('partials.pager') }}
@endsection
