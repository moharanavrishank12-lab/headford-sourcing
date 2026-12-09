@if (\App\Services\Captcha::enabled())
  <div class="cf-turnstile" data-sitekey="{{ \App\Models\Setting::get('turnstile_site_key') }}"></div>
  @once
    @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush
  @endonce
@endif
