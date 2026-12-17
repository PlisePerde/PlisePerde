<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The ready-made sizes of the prices page's price map (spec 087, ADR-0826), "width x height" in centimetres. The first one is the size
 * the map opens with; the price list table shows them all, smallest area first.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pricing.atlas_sizes', ['100x150', '60x90', '120x180', '140x200', '150x250']);
    }

    public function down(): void
    {
        $this->migrator->delete('pricing.atlas_sizes');
    }
};
