@extends('layouts.admin')
@section('title', 'Autopilot run')
@section('content')
<div class="page-head"><div><a class="small" href="{{ route('admin.autopilot') }}">&larr; Autopilot</a><h1>{{ \Illuminate\Support\Str::headline($run->job) }}</h1><p class="muted" style="margin:6px 0 0">{{ $run->created_at->setTimezone('Asia/Kolkata')->format('l d M Y, h:i A') }} IST &middot; {{ $job[0] }}</p></div></div>
<div class="card" style="max-width:920px">
  <p><span class="badge {{ ['ok' => 'badge-ok', 'alert' => 'badge-orange', 'failed' => 'badge-bad'][$run->status] ?? 'badge-grey' }}">{{ $run->status }}</span> {{ $run->headline }}</p>
  @if (! empty($run->data['todo']))
    <h3>Waiting for you</h3>
    <ul>@foreach ($run->data['todo'] as $label => $count)<li><b>{{ $count }}</b> {{ $label }}</li>@endforeach</ul>
  @endif
  @if ($run->data)
    <details><summary>All numbers</summary><pre class="cms-pre">{{ json_encode($run->data['numbers'] ?? $run->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></details>
  @endif
</div>
@endsection
