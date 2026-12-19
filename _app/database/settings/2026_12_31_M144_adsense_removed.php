<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Takes Google AdSense off the site (owner's decision 19.12.2026, the ad library slowed every page): the publisher id, the switch that
 * loaded the library without a cookie choice and the publisher's own `ads.txt` line. Another line in `ads.txt` is left alone.
 */
return new class extends SettingsMigration
{
    private const string ADS_TXT_LINE = 'google.com, pub-5127740719707800, DIRECT, f08c47fec0942fa0';

    public function up(): void
    {
        $this->migrator->deleteIfExists('integrations.adsense_publisher_id');
        $this->migrator->deleteIfExists('integrations.adsense_without_consent');
        $this->migrator->update('integrations.ads_txt_lines', static fn (?string $lines): ?string => trim((string) $lines) === self::ADS_TXT_LINE ? null : $lines);
    }

    public function down(): void
    {
        // AdSense is not brought back by a rollback.
    }
};
