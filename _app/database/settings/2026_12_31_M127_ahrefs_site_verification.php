<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Ahrefs Webmaster Tools' ownership tag of the storefront head (owner's decision 15.12.2026), beside the Google and Bing codes.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.ahrefs_site_verification', '3ac375ca90419b217f1430c7b2b411b5220bcabeb08ffcf0f18707003c4dbcf5');
    }

    public function down(): void
    {
        $this->migrator->delete('seo.ahrefs_site_verification');
    }
};
