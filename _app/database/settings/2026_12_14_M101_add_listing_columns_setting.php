<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * How many product cards stand in a row until the shopper picks a number, and a batch of sixteen for "show more" (ADR-0761). A page
 * size the shop owner changed is left as it is.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.listing_columns', 4);
        $this->migrator->update('appearance.products_per_page', static fn (int $perPage): int => $perPage === 12 ? 16 : $perPage);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.listing_columns');
        $this->migrator->update('appearance.products_per_page', static fn (int $perPage): int => $perPage === 16 ? 12 : $perPage);
    }
};
