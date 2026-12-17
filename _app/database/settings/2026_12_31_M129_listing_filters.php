<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The general filter setup of category listings moves from config/listing.php into the panel (spec 096, LST-19): every group the
 * config names, in its order and open state, visible. A category with its own setup keeps it.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $groups = array_map(static fn (array $group): array => ['key' => (string) $group['key'], 'open' => (bool) $group['open'], 'visible' => true], config()->array('listing.default_filters'));

        $this->migrator->add('appearance.listing_filters', array_values($groups));
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.listing_filters');
    }
};
