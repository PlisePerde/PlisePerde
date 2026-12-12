<?php

declare(strict_types=1);

namespace App\Services\AppDevices;

use Illuminate\Http\Request;

/**
 * Tells whether a request comes from the store app of the app stores: the shell names itself in the browser identity (ADR-0799).
 */
final class StoreAppAgent
{
    public static function sent(Request $request): bool
    {
        return str_contains((string) $request->userAgent(), config()->string('app_shell.agent_token'));
    }
}
