@extends('layouts.admin')
@section('title', 'FAQs')
@section('content')
<div class="page-head"><div><h1>FAQs</h1><p class="muted" style="margin:6px 0 0">Questions and answers shown at the bottom of a page. Lower "Order" numbers show first. Answers can use <code>**bold**</code> and <code>[links](/contact)</code>, and words like <code>{fee_rate}</code> fill in by themselves.</p></div></div>
@foreach (\App\Models\Faq::PAGES as $page => $pageLabel)
  <h2 style="margin-top:20px">{{ $pageLabel }}</h2>
  <div class="grid" style="max-width:920px">
    @foreach ($faqs[$page] ?? [] as $f)
      <form method="post" action="{{ route('admin.faqs.update', $f) }}" class="card form">
        @csrf <input type="hidden" name="page" value="{{ $page }}">
        <div><label>Question</label><input name="question" type="text" required maxlength="300" value="{{ $f->question }}"></div>
        <div><label>Answer</label><textarea name="answer" required maxlength="3000" style="min-height:90px">{{ $f->answer }}</textarea></div>
        <div style="display:flex;gap:14px;align-items:end;flex-wrap:wrap">
          <div style="max-width:110px"><label>Order</label><input name="sort_order" type="number" min="0" max="999" value="{{ $f->sort_order }}"></div>
          <input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1" @checked($f->is_active)> Show on website</label>
          <button class="btn btn-dark btn-sm" type="submit">Save</button>
          <button class="btn btn-danger btn-sm" type="submit" form="del-faq-{{ $f->id }}">Delete</button>
        </div>
      </form>
      <form method="post" action="{{ route('admin.faqs.delete', $f) }}" id="del-faq-{{ $f->id }}" data-confirm="Delete this question?">@csrf @method('DELETE')</form>
    @endforeach
    <form method="post" action="{{ route('admin.faqs.store') }}" class="card form" style="border-style:dashed">
      @csrf <input type="hidden" name="page" value="{{ $page }}"><input type="hidden" name="is_active" value="1">
      <h3>Add a question to {{ $pageLabel }}</h3>
      <div><label>Question</label><input name="question" type="text" required maxlength="300"></div>
      <div><label>Answer</label><textarea name="answer" required maxlength="3000" style="min-height:80px"></textarea></div>
      <div style="display:flex;gap:14px;align-items:end"><div style="max-width:110px"><label>Order</label><input name="sort_order" type="number" min="0" max="999" value="{{ (($faqs[$page] ?? collect())->max('sort_order') ?? 0) + 10 }}"></div><button class="btn btn-primary btn-sm" type="submit">Add</button></div>
    </form>
  </div>
@endforeach
@endsection
