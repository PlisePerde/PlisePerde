<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * How many months a before/after photo of a visit is kept (HZM-38, data-retention.md "Randevu ve teslim onayı", ADR 0150).
 * Empty keeps the photos for ever: the counsel-confirmed period (recommendation: warranty period + 2 years, Q-14) is entered
 * here, and until then nothing is purged (RET-02, RET-03).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('retention.installation_photo_retention_months');
    }
};
