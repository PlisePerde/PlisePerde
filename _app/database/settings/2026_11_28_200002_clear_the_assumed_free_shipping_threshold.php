<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * ADR-0146 item 12: the free shipping threshold is a business decision typed in the panel; until then there is none and no
 * progress bar. The assumed 2.000 TL of 2026_11_26_985001 is removed again. Any other figure was typed by the shop and stays.
 */
return new class extends SettingsMigration
{
    private const array ASSUMED = ['TRY' => 200000];

    public function up(): void
    {
        // The stored map reaches the closure as an object, so it is compared as an array.
        $this->migrator->update('shipping.free_shipping_thresholds', static fn (mixed $thresholds): mixed => $thresholds !== null && (array) $thresholds === self::ASSUMED ? null : $thresholds);
    }
};
