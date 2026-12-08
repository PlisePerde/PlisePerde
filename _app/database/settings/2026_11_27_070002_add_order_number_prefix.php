<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Q-61: the prefix of new order numbers (PP-2026-123). The administrator changes it when the brand changes.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('orders.number_prefix', 'PP');
    }
};
