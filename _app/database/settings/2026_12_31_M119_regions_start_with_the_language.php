<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The language of the page starts the region (14.12.2026, ADR-0806): English shows dollars, German, French and Dutch euros, Turkish liras,
 * until the visitor picks a region or gives a delivery address. The new source `locale` goes first in the detection order, and the
 * rate type of the exchange rate (never guessed, SED-08) is the one the TCMB service names `forex_selling`. A value the owner has already
 * set in the panel is kept.
 */
return new class extends SettingsMigration
{
    private const array OLD_ORDER = ['saved_address', 'ip_country', 'manual'];

    public function up(): void
    {
        $this->migrator->add('regions.locale_countries', ['tr' => 'TR', 'en' => 'US', 'de' => 'DE', 'fr' => 'FR', 'nl' => 'NL']);

        $this->migrator->update('regions.detection_order', static fn (mixed $order): array => $order === self::OLD_ORDER ? ['locale', ...self::OLD_ORDER] : (array) $order);
        $this->migrator->update('regions.fx_rate_type', static fn (mixed $type): string => blank($type) ? 'forex_selling' : (string) $type);
    }

    public function down(): void
    {
        $this->migrator->delete('regions.locale_countries');
    }
};
