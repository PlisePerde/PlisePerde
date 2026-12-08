<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Regions\BaseCurrency;
use App\Settings\RegionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * M16, only while an active zone sells in a foreign currency: red (P1) when that currency has no rate that is still usable, so
 * its payment step is closed; yellow when a business day's update time has passed by the grace period without a new read.
 */
final readonly class ExchangeRateProbe implements HealthProbe
{
    public function __construct(private BaseCurrency $baseCurrency, private RegionSettings $regions) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $findings = [];
        $currencies = DB::table('zones')->where('is_active', true)->where('currency_code', '<>', $this->baseCurrency->code())->distinct()->orderBy('currency_code')->pluck('currency_code');

        foreach ($currencies as $currency) {
            $newest = DB::table('fx_rates')->where('base_currency_code', $currency)->where('quote_currency_code', $this->baseCurrency->code())->where('is_stale', false)->max('fetched_at');

            if ($newest === null || CarbonImmutable::parse((string) $newest, 'UTC')->lessThan(now()->subHours($this->regions->fx_stale_after_hours))) {
                $findings[] = new HealthFinding(HealthFinding::P1, 'M16', 'No usable exchange rate for '.$currency.': its payment step is closed.');

                continue;
            }

            if ($this->todaysUpdateIsOverdue(CarbonImmutable::parse((string) $newest, 'UTC'))) {
                $findings[] = new HealthFinding(HealthFinding::P3, 'M16', 'The expected daily exchange rate for '.$currency.' has not arrived.');
            }
        }

        return $findings;
    }

    private function todaysUpdateIsOverdue(CarbonImmutable $newest): bool
    {
        $now = CarbonImmutable::now(config()->string('fx.timezone'));
        $due = $now->setTimeFromTimeString($this->regions->fx_update_time);

        return $now->isWeekday() && $now->greaterThan($due->addMinutes(config()->integer('ops_alert.fx_grace_minutes'))) && $newest->lessThan($due);
    }
}
