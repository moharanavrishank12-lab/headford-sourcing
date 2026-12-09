@php $c = $category->compliance ?? 'standard'; @endphp
<span class="badge {{ ['standard' => 'badge-ok', 'labeling' => 'badge-warn', 'restricted' => 'badge-bad'][$c] ?? 'badge-grey' }}">{{ $category->complianceLabel() }}</span>
