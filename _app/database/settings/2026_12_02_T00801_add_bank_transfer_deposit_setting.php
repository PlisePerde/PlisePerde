<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * TD-008: the share of the order total, in whole percent, a bank transfer must reach to be accepted as a deposit. Empty means no
 * deposit is accepted and a short transfer is rejected as before (ODM-32).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.bank_transfer_deposit_percent');
    }

    public function down(): void
    {
        $this->migrator->delete('payments.bank_transfer_deposit_percent');
    }
};
