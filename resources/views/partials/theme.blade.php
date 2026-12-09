@php
  // Only #rrggbb values are ever stored (checked on save) and checked again here, so nothing else can reach the CSS.
  $hex = fn ($k, $d) => preg_match('/^#[0-9a-f]{6}$/i', (string) \App\Models\Setting::get($k)) ? \App\Models\Setting::get($k) : $d;
  $c = ['accent' => $hex('color_accent', '#ffc59e'), 'soft' => $hex('color_soft', '#bcd6ec'), 'dark' => $hex('color_dark', '#3b3e48'), 'page' => $hex('color_page', '#fbfaf7')];
@endphp
@if ($c !== ['accent' => '#ffc59e', 'soft' => '#bcd6ec', 'dark' => '#3b3e48', 'page' => '#fbfaf7'])
<style>:root{--orange:{{ $c['accent'] }};--orange-soft:color-mix(in srgb, {{ $c['accent'] }} 22%, #fff);--orange-line:color-mix(in srgb, {{ $c['accent'] }} 80%, #000);--blue:{{ $c['soft'] }};--blue-soft:color-mix(in srgb, {{ $c['soft'] }} 35%, #fff);--blue-line:color-mix(in srgb, {{ $c['soft'] }} 85%, #000);--night:{{ $c['dark'] }};--night-2:color-mix(in srgb, {{ $c['dark'] }} 88%, #fff);--paper:{{ $c['page'] }}}</style>
@endif
