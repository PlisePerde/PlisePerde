<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The products of a category under its item in the main menu (ADR-0769): on by default, six products at most.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.menu_products_enabled', true);
        $this->migrator->add('appearance.menu_products_limit', 6);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.menu_products_enabled');
        $this->migrator->delete('appearance.menu_products_limit');
    }
};
