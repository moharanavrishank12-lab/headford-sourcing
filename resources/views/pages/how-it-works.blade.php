@extends('layouts.site')
@section('title', cms('seo.how.title'))
@section('description', cms('seo.how.description'))
@section('content')
@php
  $feeRate = rtrim(rtrim(number_format($settings['service_fee_rate'], 1), '0'), '.');
  $steps = cms_lines('how.steps');
@endphp
<div class="narrow" style="max-width:860px">
  <div class="page-head"><div><span class="eyebrow">{{ cms('how.eyebrow') }}</span><h1>{{ cms('how.title') }}</h1><p class="muted" style="margin:6px 0 0">{{ cms('how.intro') }}</p></div></div>

  @if ($steps)
  <ol class="timeline" style="margin-bottom:28px">
    @foreach ($steps as $i => $line)
      @php [$t, $d] = array_pad(array_map('trim', explode('|', $line, 2)), 2, ''); @endphp
      <li class="{{ $loop->last ? 'current' : 'done' }}"><span class="dot"></span><strong>{{ $i + 1 }}. {{ $t }}</strong>@if ($d)<span class="small">{{ $d }}</span>@endif</li>
    @endforeach
  </ol>
  @endif

  <h2>{{ cms('how.fees_title') }}</h2>
  <div class="table-wrap" style="margin-bottom:24px"><table>
    <thead><tr><th>What</th><th>Cost</th><th>When</th></tr></thead>
    <tbody>
      <tr><td>Sourcing request and factory quotes</td><td>Free</td><td>-</td></tr>
      <tr><td>Sourcing fee</td><td>{{ $feeRate }}% of factory price, minimum ${{ number_format($settings['min_service_fee']) }} per order</td><td>50% at order confirmation, 50% before shipping</td></tr>
      <tr><td>First factory verification for a new brand</td><td>Free</td><td>-</td></tr>
      <tr><td>Extra inspections</td><td>${{ number_format($inspectionFee) }} each + travel</td><td>With the next fee invoice</td></tr>
      <tr><td>Samples and courier</td><td>At cost</td><td>Before the sample ships</td></tr>
    </tbody>
  </table></div>
  <p class="small muted">{{ cms('how.fees_note') }}</p>
  

  <h2 style="margin-top:28px">{{ cms('how.checks_title') }}</h2>
  <div class="grid grid-2">
    <div class="card"><h3>{{ cms('how.check1_title') }}</h3><p class="small">{{ cms('how.check1_text') }}</p></div>
    <div class="card"><h3>{{ cms('how.check2_title') }}</h3><p class="small">{{ cms('how.check2_text') }}</p></div>
  </div>
</div>
@include('partials.faqs', ['page' => 'how', 'heading' => 'Questions'])
<div class="narrow" style="max-width:860px;padding-bottom:40px">
  <div class="band-dark"><div><h2>{{ cms('how.band_title') }}</h2><p>{{ cms('how.band_text') }}</p></div><div><a class="btn btn-primary" href="{{ route('register') }}">{{ cms('how.band_cta') }}</a></div></div>
</div>
@endsection
