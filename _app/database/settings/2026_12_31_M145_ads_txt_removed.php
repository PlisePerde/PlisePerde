<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * `/ads.txt` named the AdSense publisher only; with AdSense gone (M144, owner's decision 19.12.2026) its setting goes too.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('integrations.ads_txt_lines');
    }

    public function down(): void
    {
        $this->migrator->add('integrations.ads_txt_lines');
    }
};
