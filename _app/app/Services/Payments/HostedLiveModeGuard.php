<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Exceptions\Payments\ProviderException;
use App\Services\Operations\LiveMode;

/**
 * ENT-08: a provider's `live` mode moves real money, so outside production it is refused before any request leaves.
 */
final class HostedLiveModeGuard
{
    public static function assertAllowed(string $provider, ?string $mode): void
    {
        if (LiveMode::refused($mode)) {
            throw ProviderException::sessionRefused($provider, 'live mode is refused outside production');
        }
    }
}
