<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // STK-24 / ODM: the one-time extension of a bank transfer stays hidden until Q-58 is decided.
        $this->migrator->add('payments.bank_transfer_extension_enabled', false);
    }
};
