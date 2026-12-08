<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\Cache;

/**
 * Carriers without a webhook are asked every `shipping.tracking_poll_minutes` minutes (KRG-29); while the setting is empty
 * the configured default interval applies. The scheduler asks every minute whether a round is due.
 */
final readonly class TrackingSchedule
{
    private const string LAST_RUN_KEY = 'shipping.tracking.last_round';

    public function __construct(private ShippingSettings $settings) {}

    public function intervalMinutes(): int
    {
        return max(1, $this->settings->tracking_poll_minutes ?? config()->integer('shipping.default_poll_minutes'));
    }

    public function isDue(): bool
    {
        $last = Cache::get(self::LAST_RUN_KEY);

        return ! is_int($last) || now()->getTimestamp() - $last >= $this->intervalMinutes() * 60;
    }

    public function ran(): void
    {
        Cache::forever(self::LAST_RUN_KEY, now()->getTimestamp());
    }
}
