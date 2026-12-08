<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\HourlySignals;
use App\Services\Operations\Health\Threshold;
use Illuminate\Support\Facades\DB;

/**
 * M21 (highest cumulative query time of one request), M22 (database deadlocks and lock wait timeouts) and M23 (75th percentile
 * of real visitors' LCP over 28 days, only with enough samples), plus M28 (failed carrier tracking requests).
 */
final readonly class PerformanceProbe implements HealthProbe
{
    public function __construct(private HourlySignals $signals) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        return array_values(array_filter([
            Threshold::above('query_time_ms')->judge($this->signals->highest(HourlySignals::SLOW_REQUEST_MS), 'M21', HealthFinding::P3, 'A request spent :value ms in database queries (limit :limit).'),
            Threshold::atLeast('deadlocks_hour')->judge($this->signals->total(HourlySignals::DEADLOCKS), 'M22', HealthFinding::P2, ':value deadlock(s) or lock wait timeout(s) in the last two hours (limit :limit).'),
            $this->largestContentfulPaint(),
            Threshold::atLeast('carrier_errors_hour')->judge($this->signals->total(HourlySignals::CARRIER_ERRORS), 'M28', HealthFinding::P2, ':value carrier status request(s) failed in the last two hours (limit :limit).'),
        ]));
    }

    private function largestContentfulPaint(): ?HealthFinding
    {
        $samples = static fn () => DB::table('web_vitals_samples')->where('metric', 'LCP')->where('created_at', '>=', now()->subDays(config()->integer('ops_alert.rum_window_days')));
        $count = $samples()->count();

        if ($count < config()->integer('ops_alert.rum_minimum_samples')) {
            return null;
        }

        // LCP is a time: the stored integer is already milliseconds (WebVitalsRecorder).
        $p75 = (int) $samples()->orderBy('value_milli')->offset(intdiv($count * 3 + 3, 4) - 1)->limit(1)->value('value_milli');

        return Threshold::atLeast('lcp_p75_ms')->judge($p75, 'M23', HealthFinding::P3, 'The 28-day LCP p75 of real visitors is :value ms (limit :limit).');
    }
}
