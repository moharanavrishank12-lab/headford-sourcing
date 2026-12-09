@extends('layouts.site')
@section('title', cms('seo.rules.title'))
@section('description', cms('seo.rules.description'))
@section('content')
<div class="container">
  <div class="page-head"><div><span class="eyebrow">{{ cms('rules.eyebrow') }}</span><h1>{{ cms('rules.title') }}</h1><p class="muted" style="margin:6px 0 0;max-width:760px">{{ cms('rules.intro') }}</p></div></div>
  <p class="note small" style="max-width:860px"><b>Tariffs today:</b> {{ $tariffNote }}</p>
  <div class="table-wrap" style="margin-top:16px">
    <table>
      <thead><tr><th>Category</th><th>Typical HTS</th><th class="num">US base duty (estimate)</th><th>Rules</th><th>What it means</th></tr></thead>
      <tbody>
        @foreach ($categories as $c)
          <tr>
            <td><b>{{ $c->name }}</b><br><span class="small muted">{{ $c->short_description }}</span></td>
            <td class="small">{{ $c->hts_hint }}</td>
            <td class="num">{{ rtrim(rtrim(number_format($c->us_mfn_rate, 2), '0'), '.') }}%</td>
            <td>@include('partials.compliance-badge', ['category' => $c])</td>
            <td class="small">{{ $c->compliance_note }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="grid grid-3" style="margin-top:24px">
    @foreach ([1, 2, 3] as $i)
      <div class="card"><h3>{{ cms("rules.card{$i}_title") }}</h3><p class="small">{{ cms("rules.card{$i}_text") }}</p></div>
    @endforeach
  </div>
  <p class="small muted" style="margin-top:20px">{{ cms('rules.disclaimer') }}</p>
</div>
@endsection
