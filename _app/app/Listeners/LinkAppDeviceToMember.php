<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\AppDevices\AppDeviceRegistrar;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

/**
 * The phone that registered in this session follows the member: it is linked at sign-in and released at sign-out, so a
 * notification never reaches someone else's phone (spec 092 R3).
 */
final readonly class LinkAppDeviceToMember
{
    public function __construct(private AppDeviceRegistrar $devices) {}

    public function handle(Login|Logout $event): void
    {
        $deviceId = session(AppDeviceRegistrar::SESSION_KEY);

        if (! is_int($deviceId)) {
            return;
        }

        $this->devices->link($deviceId, $event instanceof Login ? (int) $event->user->getAuthIdentifier() : null);
    }
}
