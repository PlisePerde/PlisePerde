<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The library pictures a product or a category without one of its own shows (owner's decision 17.12.2026, ADR-0822). Empty here;
 * the data migration M546 stores the owner's picture and fills them.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('catalog.default_product_media_id', null);
        $this->migrator->add('catalog.default_category_media_id', null);
    }

    public function down(): void
    {
        $this->migrator->delete('catalog.default_product_media_id');
        $this->migrator->delete('catalog.default_category_media_id');
    }
};
