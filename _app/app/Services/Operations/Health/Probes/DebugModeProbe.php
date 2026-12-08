<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;

/**
 * M30: debug mode left on in production. It shows stack traces and environment values to visitors, so it is reported at once.
 */
final readonly class DebugModeProbe implements HealthProbe
{
    public function needsDatabase(): bool
    {
        return false;
    }

    public function findings(): array
    {
        if (! app()->isProduction() || ! config()->boolean('app.debug')) {
            return [];
        }

        return [new HealthFinding(HealthFinding::P1, 'M30', 'APP_DEBUG is on in production: stack traces and settings can leak to visitors. Set APP_DEBUG=false.')];
    }
}
