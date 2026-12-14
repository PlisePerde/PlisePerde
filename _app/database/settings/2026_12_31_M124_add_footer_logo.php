<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The footer lockup (14.12.2026): the brand's wordmark with its slogan and maker line, made for the dark footer. The file is the owner's;
 * it is uploaded again in the general settings (Images) when it changes. Empty means the plain logo in white.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.footer_logo', 'branding/plise-perde-logo-footer.svg');
    }

    public function down(): void
    {
        $this->migrator->delete('general.footer_logo');
    }
};
