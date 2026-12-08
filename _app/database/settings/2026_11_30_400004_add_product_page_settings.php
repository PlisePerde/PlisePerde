<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The share button of the product page (U-10) and showing its sections as folding blocks instead of tabs (U-06).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.product_share_enabled', true);
        $this->migrator->add('appearance.product_sections_folded', false);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.product_share_enabled');
        $this->migrator->delete('appearance.product_sections_folded');
    }
};
