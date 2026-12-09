<div class="btn-row" style="margin-bottom:16px">
  @foreach ([['admin.teams', 'Dashboard'], ['admin.teams.items', 'Work'], ['admin.teams.brain', 'Brain'], ['admin.teams.runs', 'Daily log']] as [$r, $l])
    <a class="btn btn-sm {{ request()->routeIs($r) ? 'btn-blue' : 'btn-ghost' }}" href="{{ route($r) }}">{{ $l }}</a>
  @endforeach
</div>
