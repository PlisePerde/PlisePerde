<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Settings\SecuritySettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel sessions follow settings: security.session_lifetime_minutes when it is set (Q-39 leaves it empty by default).
 * Registered before StartSession on the admin panel so the session starts with the configured lifetime.
 */
final class ApplySessionLifetime
{
    public function handle(Request $request, Closure $next): Response
    {
        $minutes = rescue(static fn (): ?int => app(SecuritySettings::class)->session_lifetime_minutes, null, false);

        if (is_int($minutes) && $minutes > 0) {
            config(['session.lifetime' => $minutes]);
        }

        return $next($request);
    }
}
