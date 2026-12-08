<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The two step withdrawal button of the order page and its footer link (H-01).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('returns.online_withdrawal_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('returns.online_withdrawal_enabled');
    }
};
