<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Google AdSense (owner's decision 19.12.2026): the publisher id feeds the account tag of the head, the ad script that loads after a
 * marketing choice and the CSP hosts; the same publisher's `ads.txt` line is stored beside it, but only while that setting is empty.
 *
 * To take AdSense off, see docs/10-operations/adsense.md.
 */
return new class extends SettingsMigration
{
    private const string PUBLISHER = 'ca-pub-5127740719707800';

    private const string ADS_TXT_LINE = 'google.com, pub-5127740719707800, DIRECT, f08c47fec0942fa0';

    public function up(): void
    {
        $this->migrator->add('integrations.adsense_publisher_id', self::PUBLISHER);
        $this->migrator->update('integrations.ads_txt_lines', static fn (?string $lines): ?string => $lines === null || trim($lines) === '' ? self::ADS_TXT_LINE : $lines);
    }

    public function down(): void
    {
        $this->migrator->delete('integrations.adsense_publisher_id');
        $this->migrator->update('integrations.ads_txt_lines', static fn (?string $lines): ?string => $lines === self::ADS_TXT_LINE ? null : $lines);
    }
};
