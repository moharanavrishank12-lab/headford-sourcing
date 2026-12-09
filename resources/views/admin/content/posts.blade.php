@extends('layouts.admin')
@section('title', $type === 'page' ? 'Extra pages' : 'Blog posts')
@section('content')
<div class="page-head"><div><h1>{{ $type === 'page' ? 'Extra pages' : 'Blog posts' }}</h1><p class="muted" style="margin:6px 0 0">{{ $type === 'page' ? 'Pages like About us or Case studies, at /pages/your-page. Add them to a menu under Menus.' : 'Guides at /blog. Good guides bring US brands from Google.' }}</p></div>
  <div class="btn-row">
    <a class="btn btn-sm {{ $type === 'post' ? 'btn-blue' : 'btn-ghost' }}" href="{{ route('admin.posts') }}">Blog posts</a>
    <a class="btn btn-sm {{ $type === 'page' ? 'btn-blue' : 'btn-ghost' }}" href="{{ route('admin.posts', ['type' => 'page']) }}">Extra pages</a>
    <a class="btn btn-primary btn-sm" href="{{ route('admin.posts.create', ['type' => $type]) }}">{{ $type === 'page' ? 'New page' : 'New post' }}</a>
  </div></div>
<div class="table-wrap"><table>
  <thead><tr><th>Title</th><th>Status</th><th>Address</th><th>Updated</th><th></th></tr></thead>
  <tbody>
  @forelse ($posts as $p)
    <tr>
      <td><b>{{ $p->title }}</b></td>
      <td>@if ($p->isLive())<span class="badge badge-ok">Live</span>@elseif ($p->status === 'published')<span class="badge badge-blue">Scheduled {{ $p->published_at->format('d M') }}</span>@else<span class="badge badge-grey">Draft</span>@endif</td>
      <td class="small"><a href="{{ $p->url() }}" target="_blank" rel="noopener">{{ parse_url($p->url(), PHP_URL_PATH) }}</a></td>
      <td class="small">{{ $p->updated_at->format('d M Y') }}</td>
      <td><a class="btn btn-ghost btn-sm" href="{{ route('admin.posts.edit', $p) }}">Edit</a></td>
    </tr>
  @empty
    <tr><td colspan="5" class="muted">Nothing yet.</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $posts->links('partials.pager') }}
@endsection
