<?php

namespace App\Services;

use App\Models\Setting;

/**
 * US landed cost estimate. Same formula as public/js/calculator.js: keep both in sync.
 *
 * US Customs charges duty on the transaction value (roughly FOB), not on freight.
 *   duty      = FOB x (base HTS % + extra tariff % [+ old China list % for China])
 *   MPF       = FOB x 0.3464%, kept between the yearly minimum and maximum
 *   HMF       = FOB x 0.125%, sea shipments only
 *   freight   = given, else freight_rate % of FOB
 *   insurance = insurance_rate % of FOB
 *   total     = FOB + freight + insurance + duty + MPF + HMF + broker + inland [+ our fee]
 */
class LandedCost
{
    public static function serviceFee(float $fob): float
    {
        return round(max($fob * self::s('service_fee_rate') / 100, self::s('min_service_fee')), 2);
    }

    public static function calculate(array $in): array
    {
        $origin = ($in['origin'] ?? 'india') === 'china' ? 'china' : 'india';
        $qty = max(1, (int) ($in['quantity'] ?? 1));
        $fob = max(0, (float) ($in['unit_price_usd'] ?? 0)) * $qty;
        $mode = ($in['mode'] ?? 'sea') === 'air' ? 'air' : 'sea';

        $freight = self::given($in, 'freight_usd') ?? $fob * self::s('freight_rate') / 100;
        $insurance = $fob * self::s('insurance_rate') / 100;

        $mfn = (float) ($in['mfn_rate'] ?? 0);
        $extra = $origin === 'china'
            ? self::s('china_extra_tariff') + (float) ($in['china_list_rate'] ?? 0)
            : self::s('india_extra_tariff');
        $dutyRate = $mfn + $extra;
        $duty = $fob * $dutyRate / 100;

        $mpf = $fob > 0 ? min(max($fob * self::s('mpf_rate') / 100, self::s('mpf_min')), self::s('mpf_max')) : 0;
        $hmf = $mode === 'sea' ? $fob * self::s('hmf_rate') / 100 : 0;
        $broker = self::given($in, 'broker_usd') ?? self::s('broker_fee');
        $inland = self::given($in, 'inland_usd') ?? 0;
        $fee = ! empty($in['include_fee']) ? self::serviceFee($fob) : 0;

        $total = $fob + $freight + $insurance + $duty + $mpf + $hmf + $broker + $inland + $fee;

        return [
            'origin' => $origin,
            'fob' => round($fob, 2),
            'freight' => round($freight, 2),
            'insurance' => round($insurance, 2),
            'duty_rate' => round($dutyRate, 2),
            'duty' => round($duty, 2),
            'mpf' => round($mpf, 2),
            'hmf' => round($hmf, 2),
            'broker' => round($broker, 2),
            'inland' => round($inland, 2),
            'service_fee' => round($fee, 2),
            'total' => round($total, 2),
            'per_unit' => round($total / $qty, 2),
        ];
    }

    private static function given(array $in, string $key): ?float
    {
        return isset($in[$key]) && $in[$key] !== '' && $in[$key] !== null ? max(0, (float) $in[$key]) : null;
    }

    private static function s(string $key): float
    {
        return (float) Setting::get($key);
    }
}
