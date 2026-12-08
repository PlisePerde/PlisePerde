<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** Q-39 closed (ADR 0086): a priced quote is reminded 48 hours before it ends unless the setting says otherwise. */
    public function up(): void
    {
        $this->migrator->update('b2b.quote_expiry_reminder_hours', static fn (?int $hours): int => $hours ?? 48);
    }
};
