<div class="img-pick">
  <select id="{{ $name }}" name="{{ $name }}" data-img-preview="pv-{{ $name }}">
    <option value="">None</option>
    @foreach ($media as $m)
      <option value="{{ $m->path }}" data-url="{{ $m->url() }}" @selected($value === $m->path)>{{ $m->original_name }}{{ $m->alt ? ' - ' . $m->alt : '' }} ({{ $m->width }}x{{ $m->height }})</option>
    @endforeach
  </select>
  <img id="pv-{{ $name }}" class="img-pick-preview" alt="" @if ($value) src="{{ asset('uploads/' . $value) }}" @else hidden @endif>
  <span class="hint">Pictures come from <a href="{{ route('admin.media') }}" target="_blank" rel="noopener">Images</a>. Upload there first, then come back and pick it here.</span>
</div>
