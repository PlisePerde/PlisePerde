<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Q-57: a delivered order is completed after 24 hours. Only the untouched seed value (14) is replaced.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('orders.complete_after_days', static fn (int $days): int => $days === 14 ? 1 : $days);
    }
};
