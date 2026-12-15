<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Fabric samples go out free in an envelope with the plain "Kargo" carrier (owner's decision 15.12.2026). Only an unset carrier is
 * filled, so a carrier chosen in the panel stays; the envelope fee becomes zero in Turkish lira. The stored fee map reaches the closure as an object.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('shipping.sample_envelope_carrier', static fn (?string $carrier): string => $carrier ?? 'cargo');
        $this->migrator->update('shipping.sample_envelope_fees', static fn (mixed $fees): array => [...(array) ($fees ?? []), 'TRY' => 0]);
    }

    public function down(): void
    {
        $this->migrator->update('shipping.sample_envelope_carrier', static fn (?string $carrier): ?string => $carrier === 'cargo' ? null : $carrier);
        $this->migrator->update('shipping.sample_envelope_fees', static fn (mixed $fees): array => [...(array) ($fees ?? []), 'TRY' => 20000]);
    }
};
