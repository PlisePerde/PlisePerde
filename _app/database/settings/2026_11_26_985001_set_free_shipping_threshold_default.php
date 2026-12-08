<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Q-39 recommended default for the free shipping threshold, taken until the owner changes it in the panel: 2.000 TL, the figure the
 * domain documents work with (docs/03-domain/shipping.md KRG-10, cart-checkout.md SPT-10). The base is the Q-59 proposal (displayed
 * total of products and samples, services excluded). A threshold already set is never overwritten.
 */
return new class extends SettingsMigration
{
    private const int TRY_THRESHOLD_MINOR = 200000;

    public function up(): void
    {
        $this->migrator->update('shipping.free_shipping_thresholds', static fn (mixed $thresholds): array => $thresholds === null ? ['TRY' => self::TRY_THRESHOLD_MINOR] : (array) $thresholds);
    }
};
