<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class MenuLink extends Model
{
    protected $fillable = ['location', 'label', 'url', 'sort_order', 'is_active', 'new_tab'];
    protected $casts = ['is_active' => 'boolean', 'new_tab' => 'boolean'];

    public const LOCATIONS = ['header' => 'Header menu', 'footer_brands' => 'Footer column 1', 'footer_company' => 'Footer column 2'];

    public static function for(string $location)
    {
        return Cache::rememberForever('menu.' . $location, fn () => static::where('location', $location)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get());
    }

    public static function flush(): void
    {
        foreach (array_keys(self::LOCATIONS) as $l) {
            Cache::forget('menu.' . $l);
        }
    }

    // Only site paths ("/blog") or full http(s) links are allowed: never javascript: or data: links.
    public static function safeUrl(string $url): bool
    {
        $u = trim($url);

        // "//site" and "/\site" would open another website, so both are refused, as are backslashes and control characters.
        return (bool) preg_match('#^(/[^\s\\\\]*|https?://[^\s\\\\]+)$#i', $u) && ! str_starts_with($u, '//') && ! preg_match('/[\x00-\x1f\x7f]/', $u);
    }
}
