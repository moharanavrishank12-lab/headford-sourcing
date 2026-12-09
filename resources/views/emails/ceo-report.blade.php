@php $n = $d['numbers']; @endphp
<div style="font-family:Segoe UI,Arial,sans-serif;color:#111;max-width:640px;line-height:1.5">
  <h2 style="margin:0 0 4px">{{ $site }}: daily report</h2>
  <p style="margin:0 0 16px;color:#555">{{ $date->format('l, d M Y') }} (India time)</p>

  <h3 style="margin:16px 0 6px">Waiting for you</h3>
  @if ($d['todo'])
    <ul>@foreach ($d['todo'] as $label => $count)<li><b>{{ $count }}</b> {{ $label }}</li>@endforeach</ul>
    <p><a href="{{ url('/admin') }}" style="background:#ffc59e;color:#111;padding:8px 14px;border-radius:8px;text-decoration:none;font-weight:700">Open admin</a></p>
  @else
    <p>Nothing. All clear.</p>
  @endif

  <h3 style="margin:20px 0 6px">Today by team</h3>
  <table cellpadding="6" style="border-collapse:collapse;font-size:14px">
    <tr><td><b>Sales</b></td><td>{{ $n['sales']['new_buyer_accounts'] }} new buyers, {{ $n['sales']['new_sourcing_requests'] }} new requests, {{ $n['sales']['new_enquiries'] }} enquiries</td></tr>
    <tr><td><b>Operations</b></td><td>{{ $n['operations']['new_orders'] }} new orders, {{ $n['operations']['requests_with_factories'] }} requests with factories</td></tr>
    <tr><td><b>Finance</b></td><td>${{ number_format($n['finance']['fees_unpaid_usd'] + $n['finance']['fees_half_paid_usd'], 2) }} fees still to collect; new orders FOB ${{ number_format($n['finance']['fob_value_new_orders_usd'], 2) }}</td></tr>
    <tr><td><b>Field</b></td><td>{{ $n['field']['factories_waiting_documents_check'] }} factories waiting documents check, {{ $n['field']['factories_waiting_visit'] }} waiting visit</td></tr>
    <tr><td><b>Factory Scout</b></td><td>{{ $n['factory_scout']['factory_signups_last_7_days'] }} factory sign-ups in 7 days, {{ $n['factory_scout']['approved_factories_total'] }} approved in total</td></tr>
    <tr><td><b>Marketing</b></td><td>{{ $n['marketing']['guides_live'] }} guides live, {{ $n['marketing']['drafts_waiting'] }} drafts waiting</td></tr>
    <tr><td><b>Tech</b></td><td>{{ $d['health'] ?? 'not checked yet' }}</td></tr>
  </table>
  @if (count($n['operations']['orders_weekly_update_overdue']))
    <p><b>Weekly update overdue:</b> {{ collect($n['operations']['orders_weekly_update_overdue'])->join(', ') }}</p>
  @endif
  <p style="color:#777;font-size:12px;margin-top:24px">Sent by Autopilot. Change the address or switch jobs off in Admin &rsaquo; Autopilot.</p>
</div>
