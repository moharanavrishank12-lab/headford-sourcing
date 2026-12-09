<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\ContentBlock;
use App\Models\ContentRevision;
use App\Models\Setting;
use App\Models\Supplier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;
use League\CommonMark\CommonMarkConverter;

class Cms
{
    private static ?array $placeholders = null;

    public static function all(): array
    {
        return Cache::rememberForever('cms.blocks', fn () => ContentBlock::query()->pluck('value', 'key')->all());
    }

    public static function raw(string $key): string
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return (string) $all[$key];
        }

        return (string) (ContentRegistry::fields()[$key]['default'] ?? '');
    }

    public static function isCustom(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    // Plain text with placeholders filled in. Blade escapes it when printed with {{ }}.
    public static function t(string $key): string
    {
        return self::fill(self::raw($key));
    }

    public static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', self::t($key)))));
    }

    public static function image(string $key): ?string
    {
        $v = trim(self::raw($key));

        return $v !== '' && preg_match('#^(media|products|rfqs)/[A-Za-z0-9_\-./]+\.(jpg|jpeg|png|webp)$#', $v) && ! str_contains($v, '..') ? asset('uploads/' . $v) : null;
    }

    // Formatted text. Raw HTML is shown as text and unsafe links (javascript: etc.) are removed.
    public static function markdown(?string $text): HtmlString
    {
        $c = new CommonMarkConverter(['html_input' => 'escape', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]);

        return new HtmlString((string) $c->convert(self::fill((string) $text)));
    }

    public static function md(string $key): HtmlString
    {
        return self::markdown(self::raw($key));
    }

    public static function fill(string $text): string
    {
        if (! str_contains($text, '{')) {
            return $text;
        }
        self::$placeholders ??= self::placeholderValues();

        return strtr($text, self::$placeholders);
    }

    public static function placeholderValues(): array
    {
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');

        return [
            '{site_name}' => (string) Setting::get('site_name'),
            '{fee_rate}' => $n(Setting::get('service_fee_rate')),
            '{min_fee}' => number_format((float) Setting::get('min_service_fee')),
            '{min_order}' => number_format((float) Setting::get('min_order_usd')),
            '{inspection_fee}' => number_format((float) Setting::get('inspection_fee')),
            '{india_tariff}' => $n(Setting::get('india_extra_tariff')),
            '{china_tariff}' => $n(Setting::get('china_extra_tariff')),
            '{factory_count}' => (string) Supplier::where('approval', 'approved')->where('is_public', true)->where('is_verified', true)->count(),
            '{year}' => date('Y'),
        ];
    }

    public static function termsVersion(): string
    {
        return (string) (Setting::get('terms_version') ?: config('importsetu.terms_version'));
    }

    // Saves a value and keeps the previous one in history.
    public static function save(string $key, ?string $value, ?int $userId): bool
    {
        $fields = ContentRegistry::fields();
        abort_unless(isset($fields[$key]), 422, 'Unknown content field.');
        $value = $value === null ? '' : str_replace("\r\n", "\n", $value);
        $old = self::raw($key);
        if ($value === $old) {
            return false;
        }
        ContentRevision::create(['key' => $key, 'value' => $old, 'user_id' => $userId]);
        // Keep the newest 50 versions of each text so the database stays small.
        $keep = ContentRevision::where('key', $key)->latest('id')->skip(50)->take(1)->value('id');
        if ($keep) {
            ContentRevision::where('key', $key)->where('id', '<=', $keep)->delete();
        }
        if ($value === $fields[$key]['default']) {
            ContentBlock::where('key', $key)->delete();
        } else {
            ContentBlock::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
        }
        self::flush();
        if (in_array($key, ['legal.terms', 'legal.supplier_terms'], true)) {
            Setting::put('terms_version', now()->format('Y-m-d H:i'));
            ActivityLog::record('terms_changed', $key . ' -> version ' . now()->format('Y-m-d H:i'), $userId);
        }

        return true;
    }

    public static function reset(string $key, ?int $userId): void
    {
        $default = ContentRegistry::fields()[$key]['default'] ?? '';
        self::save($key, $default, $userId);
    }

    public static function flush(): void
    {
        Cache::forget('cms.blocks');
        self::$placeholders = null;
    }
}
