@php $faqs = \Illuminate\Support\Facades\Cache::rememberForever('faqs.' . $page, fn () => \App\Models\Faq::for($page)->get()); @endphp
@php \App\Support\Seo::add(\App\Support\Seo::faqPage($faqs)); @endphp
@if ($faqs->isNotEmpty())
<section class="section" style="padding-top:0">
  <div class="narrow">
    <h2>{{ $heading }}</h2>
    @foreach ($faqs as $f)
      <details class="faq"><summary>{{ \App\Support\Cms::fill($f->question) }}</summary><div class="faq-a">{{ \App\Support\Cms::markdown($f->answer) }}</div></details>
    @endforeach
  </div>
</section>
@endif
