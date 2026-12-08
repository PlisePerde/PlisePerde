<?php

declare(strict_types=1);

namespace App\Services\Operations;

/**
 * ENT-08: a provider's `live` mode moves real money or sends real messages, so only a production installation may use it.
 */
final class LiveMode
{
    public const string LIVE = 'live';

    public static function refused(?string $mode): bool
    {
        return $mode === self::LIVE && ! app(ProviderEnvironment::class)->allowsLive();
    }
}
