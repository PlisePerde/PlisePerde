<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;

/**
 * Stores one anonymous Core Web Vitals sample. CLS is a small unitless number, so it is kept in thousandths; the other metrics are milliseconds.
 */
final class WebVitalsRecorder
{
    private const string UNITLESS_METRIC = 'CLS';

    private const int UNITLESS_FACTOR = 1000;

    public function record(string $metric, float $value, string $pageType, string $device, string $locale): void
    {
        DB::table('web_vitals_samples')->insert([
            'metric' => $metric,
            'value_milli' => (int) round($metric === self::UNITLESS_METRIC ? $value * self::UNITLESS_FACTOR : $value),
            'page_type' => $pageType,
            'device' => $device,
            'locale' => $locale,
            'created_at' => now(),
        ]);
    }
}
