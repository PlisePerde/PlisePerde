<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Audit\FailedLoginBurst;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;

/**
 * M26: failed sign-ins and lockouts inside the window; a burst points to guessed or leaked credentials.
 */
final readonly class LoginBurstProbe implements HealthProbe
{
    public function __construct(private FailedLoginBurst $logins) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $window = config()->integer('ops_alert.failed_login_window_minutes');
        $finding = Threshold::atLeast('failed_logins')->judge($this->logins->count(now()->subMinutes($window)), 'M26', HealthFinding::P2, ':value failed sign-in(s) in the last '.$window.' minutes (limit :limit).');

        return $finding instanceof HealthFinding ? [$finding] : [];
    }
}
