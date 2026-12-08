<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The confirmation date and the own periods of the destruction run (data-retention.md §3, RET-02, RET-03). All start empty:
 * held-back categories are only counted until counsel confirms.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['lawyer_confirmed_on', 'cookie_consent_retention_years', 'buyer_key_retention_months', 'cod_refusal_retention_months', 'service_record_retention_years', 'request_retention_years'] as $name) {
            $this->migrator->add('retention.'.$name);
        }
    }
};
