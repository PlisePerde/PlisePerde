<?php

declare(strict_types=1);

namespace App\Services\Messaging\Push;

use App\Contracts\PushProvider;
use App\Enums\AppPlatform;

/**
 * Picks the push service that serves a phone's platform. A platform whose service is not set up yet (Android until Firebase
 * is connected) has none, and the message log says so instead of failing.
 */
final readonly class PushProviders
{
    public function __construct(private ApnsProvider $apns) {}

    public function for(AppPlatform $platform): ?PushProvider
    {
        return match ($platform) {
            AppPlatform::Ios => $this->apns->isConfigured() ? $this->apns : null,
            AppPlatform::Android => null,
        };
    }
}
