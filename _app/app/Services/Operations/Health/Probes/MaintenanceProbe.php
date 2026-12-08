<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use App\Settings\MaintenanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * M29: maintenance mode left on. The announced return time having passed is reported at once; without it the minutes since
 * the monitor first saw the shop closed are judged.
 */
final readonly class MaintenanceProbe implements HealthProbe
{
    private const string SINCE_KEY = 'ops:maintenance:seen-since';

    public function __construct(private MaintenanceSettings $settings) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        if (! $this->settings->enabled) {
            Cache::forget(self::SINCE_KEY);

            return [];
        }

        $since = (int) Cache::rememberForever(self::SINCE_KEY, static fn (): int => now()->getTimestamp());
        $return = $this->settings->expected_return_at;

        if ($return !== null && $return !== '' && CarbonImmutable::parse($return)->isPast()) {
            return [new HealthFinding(HealthFinding::P2, 'M29', 'The shop is still closed for maintenance although the announced return time has passed.')];
        }

        $finding = Threshold::above('maintenance_minutes')->judge(intdiv(now()->getTimestamp() - $since, 60), 'M29', HealthFinding::P2, 'The shop has been closed for maintenance for :value minutes (limit :limit).');

        return $finding instanceof HealthFinding ? [$finding] : [];
    }
}
