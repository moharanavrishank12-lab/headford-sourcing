<ol class="timeline">
  @foreach (\App\Models\Order::STAGES as $key => $label)
    @php $i = $loop->index; $cur = $order->stageIndex(); $ev = $order->events->firstWhere('status', $key); @endphp
    <li class="{{ $i < $cur ? 'done' : ($i === $cur ? ($key === 'delivered' ? 'done' : 'current') : '') }}">
      <span class="dot"></span>
      <strong>{{ $label }}</strong>
      @if ($ev)<span class="small muted">{{ $ev->created_at->format('M j, Y') }}</span>@endif
    </li>
  @endforeach
</ol>
