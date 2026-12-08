<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Calendar days a made-to-measure order waits for the measurement visit before production starts (LEG-02-0036, LEG-02-0096, ADR-0402).
 * Zero keeps every existing estimate as it was.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('production.measurement_wait_days', 0);
    }
};
