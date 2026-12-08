<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * What product cards show besides name and price (K-04).
 */
return new class extends SettingsMigration
{
    private const array KEYS = ['appearance.card_swatches_enabled', 'appearance.card_second_image_enabled', 'appearance.card_lead_time_enabled'];

    public function up(): void
    {
        foreach (self::KEYS as $key) {
            $this->migrator->add($key, true);
        }
    }

    public function down(): void
    {
        foreach (self::KEYS as $key) {
            $this->migrator->delete($key);
        }
    }
};
