<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The quote module is gone (ADR-0713), so are the only two settings of the `b2b` group.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('b2b.quote_expiry_reminder_hours');
        $this->migrator->deleteIfExists('b2b.default_quote_validity_days');
    }

    /** Brings the two settings back with their last values so the earlier migrations roll back on a development database. */
    public function down(): void
    {
        $this->migrator->add('b2b.quote_expiry_reminder_hours', 48);
        $this->migrator->add('b2b.default_quote_validity_days', 15);
    }
};
