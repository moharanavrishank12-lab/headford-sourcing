<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare Turnstile (free). Active only when both keys are saved in Admin > Rates & settings.
 */
class Captcha
{
    public static function enabled(): bool
    {
        return Setting::get('turnstile_site_key') !== '' && Setting::get('turnstile_secret') !== ''
            && Setting::get('turnstile_site_key') !== null && Setting::get('turnstile_secret') !== null;
    }

    public static function passes(?string $token, ?string $ip): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! $token) {
            return false;
        }
        try {
            $res = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => Setting::get('turnstile_secret'),
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return (bool) $res->json('success');
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
