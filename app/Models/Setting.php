<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    // Defaults used until the admin saves their own values.
    // Starting values. Admin > Rates & settings overrides them. Duty figures need a monthly check.
    public const DEFAULTS = [
        'site_name' => 'HeadFord Sourcing',
        'usd_inr' => '88.00',               // to convert factory quotes in INR
        'india_extra_tariff' => '10',       // % on top of US base duty for goods of India
        'china_extra_tariff' => '12.5',     // % on top of US base duty for goods of China (plus old list rate)
        'tariff_note' => 'US duty as of 1 Dec 2026: base HTS rate + 10% (India) or 12.5% (China, plus 7.5-25% list duty on many goods). An India-US deal could change India to 17%; without it 25% has been proposed.',
        'mpf_rate' => '0.3464',             // % of value, formal entries
        'mpf_min' => '34.58',
        'mpf_max' => '670.86',
        'hmf_rate' => '0.125',              // % of value, sea shipments only
        'insurance_rate' => '0.5',          // % of FOB, cargo insurance estimate
        'freight_rate' => '12',             // % of FOB when no freight quote is given (sea, estimate)
        'broker_fee' => '175',              // US customs broker per entry, USD estimate
        'service_fee_rate' => '8',          // our fee, % of FOB
        'min_service_fee' => '500',         // USD per order
        'inspection_fee' => '150',          // USD per inspection after the first free one
        'min_order_usd' => '2000',          // smallest bulk order (FOB)
        'min_margin_usd' => '300',          // order must leave at least this much
        'whatsapp_number' => '',
        'support_email' => '',
        'turnstile_site_key' => '',
        'turnstile_secret' => '',
    ];

    public static function get(string $key): ?string
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? self::DEFAULTS[$key] ?? null;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }
}
