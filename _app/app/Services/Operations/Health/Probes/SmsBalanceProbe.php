<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Messaging\SmsBalanceSnapshot;
use App\Services\Operations\Health\HealthFinding;

/**
 * M17 from the last credit the scheduled check read; the probe itself calls no carrier. Without a known credit it is silent.
 */
final readonly class SmsBalanceProbe implements HealthProbe
{
    public function __construct(private SmsBalanceSnapshot $snapshot) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $balance = $this->snapshot->read()['balance'];

        if ($balance === null) {
            return [];
        }

        // A credit is bad when it is low, so the levels are "below" instead of "at or above".
        [$yellow, $red] = [config()->integer('ops_alert.sms_balance_warning'), config()->integer('ops_alert.sms_balance_critical')];

        return match (true) {
            $balance < $red => [new HealthFinding(HealthFinding::P2, 'M17', 'SMS credit is '.$balance.' (below '.$red.').')],
            $balance < $yellow => [new HealthFinding(HealthFinding::P3, 'M17', 'SMS credit is '.$balance.' (below '.$yellow.').')],
            default => [],
        };
    }
}
