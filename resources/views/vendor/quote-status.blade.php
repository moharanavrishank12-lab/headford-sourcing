@php $map = ['pending_review' => ['Under review', 'badge-warn'], 'sent' => ['Sent to buyer', 'badge-blue'], 'accepted' => ['Order won', 'badge-ok'], 'rejected' => ['Not selected', 'badge-grey']]; [$t, $c] = $map[$q->status] ?? [$q->status, 'badge-grey']; @endphp
<span class="badge {{ $c }}">{{ $t }}</span>
