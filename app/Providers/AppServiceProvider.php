<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Links and form addresses always use https:// on the live site.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Separate limits so one form cannot lock people out of another.
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')) . '|' . $r->ip()));
        RateLimiter::for('register', fn (Request $r) => [Limit::perMinute(10)->by('ip|' . $r->ip()), Limit::perMinute(3)->by('email|' . strtolower((string) $r->input('email')))]);
        RateLimiter::for('contact', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('rfq', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('twofactor', fn (Request $r) => Limit::perMinute(10)->by(($r->session()->get('2fa.user') ?: $r->user()?->id ?: 'guest') . '|' . $r->ip()));
        RateLimiter::for('calculator', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        // Each door has its own counter, so busy machine calls (team API, autopilot) never lock people out of other pages.
        foreach (['install' => 10, 'deploy' => 10, 'autopilot' => 20, 'teamapi' => 120, 'teamreport' => 30, 'verify' => 6, 'resend' => 3, 'autopilotrun' => 10, 'maintenance' => 5, 'preview' => 60] as $name => $max) {
            RateLimiter::for($name, fn (Request $r) => Limit::perMinute($max)->by($name . '|' . ($r->user()?->id ?: $r->ip())));
        }

        // Email wording comes from Admin > Website content > Emails.
        VerifyEmail::toMailUsing(fn ($notifiable, string $url) => (new MailMessage)
            ->subject(cms('email.verify_subject'))
            ->line(cms('email.verify_line'))
            ->action(cms('email.verify_button'), $url)
            ->salutation(cms('email.signature')));
        ResetPassword::toMailUsing(fn ($notifiable, string $token) => (new MailMessage)
            ->subject(cms('email.reset_subject'))
            ->line(cms('email.reset_line'))
            ->action(cms('email.reset_button'), url(route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()], false)))
            ->salutation(cms('email.signature')));
    }
}
