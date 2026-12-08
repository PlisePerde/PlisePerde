<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Merchant\MerchantFeeds;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use Carbon\CarbonImmutable;

/**
 * M25: age of the newest file of every Merchant feed that should be produced. Silent while Merchant Center is off.
 */
final readonly class MerchantFeedProbe implements HealthProbe
{
    public function __construct(private MerchantFeeds $feeds) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        if (! $this->feeds->isEnabled()) {
            return [];
        }

        $findings = [];

        foreach ($this->feeds->definitions() as $key => $feed) {
            if ($this->feeds->skipReason($feed) !== null) {
                continue;
            }

            $status = $this->feeds->status($key);
            $finding = $status === null
                ? new HealthFinding(HealthFinding::P3, 'M25', 'The Merchant feed '.$key.' has not been produced yet.')
                : Threshold::above('feed_hours')->judge((int) CarbonImmutable::parse($status['generated_at'])->diffInHours(now()), 'M25', HealthFinding::P3, 'The Merchant feed '.$key.' is :value hours old (limit :limit).');

            if ($finding instanceof HealthFinding) {
                $findings[] = $finding;
            }
        }

        return $findings;
    }
}
