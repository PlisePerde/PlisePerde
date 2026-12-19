<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The AdSense script loads without a cookie choice while Google reviews the site (owner's decision 19.12.2026: "until approved, for now").
 * After the approval the owner switches it off in the panel and the script waits for a marketing choice again (docs/10-operations/adsense.md).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.adsense_without_consent', true);
    }

    public function down(): void
    {
        $this->migrator->delete('integrations.adsense_without_consent');
    }
};
