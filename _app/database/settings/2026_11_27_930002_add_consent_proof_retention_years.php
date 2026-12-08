<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * How long the proof of a commercial-message consent is kept after the consent ended (IYS-23, docs/04-database/data-retention.md).
 * Empty keeps the proof for ever: the counsel-confirmed period (recommendation 3 years, Q-14) is entered here, and until then
 * nothing is purged (RET-02, RET-03).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('retention.consent_proof_retention_years');
    }
};
