<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Values that were fixed in code: the sort choices of the lists (P-04), the number of similar products and the days of
 * the "new" badge (P-06), and further cookie rows of the cookie page (P-08).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('catalog.listing_sorts', []);
        $this->migrator->add('appearance.similar_products_count', 4);
        $this->migrator->add('appearance.new_badge_days', 30);
        $this->migrator->add('legal.additional_cookies', []);
    }

    public function down(): void
    {
        foreach (['catalog.listing_sorts', 'appearance.similar_products_count', 'appearance.new_badge_days', 'legal.additional_cookies'] as $key) {
            $this->migrator->delete($key);
        }
    }
};
