<?php

declare(strict_types=1);

namespace App\Services\Maintenance;

use App\Settings\MaintenanceSettings;
use Throwable;

/**
 * The panel switch of maintenance mode (`maintenance.enabled`, Settings > Maintenance), read next to `artisan down`.
 * When the settings cannot be read the switch counts as off: a database outage has its own error pages, and
 * `ops:down` stays available because it does not need the database to refuse visitors.
 */
final class MaintenanceSwitch
{
    public function isOn(): bool
    {
        try {
            return app(MaintenanceSettings::class)->enabled;
        } catch (Throwable) {
            return false;
        }
    }
}
