<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The made-to-order stock state on the product page says "Low Stock" once this many pieces or fewer can still be made; 0 turns it off.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.low_stock_threshold', 5);
    }

    public function down(): void
    {
        $this->migrator->delete('appearance.low_stock_threshold');
    }
};
