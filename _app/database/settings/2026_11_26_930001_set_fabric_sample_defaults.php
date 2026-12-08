<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Q-39 recommended defaults for fabric samples, taken until the owner changes them in the panel: samples may be ordered, they
 * are free (0 = free, KAT-31) and a cart holds at most five. A value already set is never overwritten.
 */
return new class extends SettingsMigration
{
    private const int FEE_MINOR = 0;

    private const int MAX_PER_ORDER = 5;

    public function up(): void
    {
        $this->migrator->update('services.sample_enabled', static fn (?bool $enabled): bool => $enabled ?? true);
        $this->migrator->update('services.sample_fee_minor', static fn (?int $fee): int => $fee ?? self::FEE_MINOR);
        $this->migrator->update('services.sample_max_per_order', static fn (?int $max): int => $max ?? self::MAX_PER_ORDER);
    }
};
