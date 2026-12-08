<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire update responses are never content: they carry "noindex, nofollow" like the panel pages they come from (ADM-06,
 * PNL-17). Livewire's persistent middleware only gates the update request and never decorates its response, and the update
 * route is shared by the panels and the storefront.
 */
final class NoIndexLivewireUpdates
{
    private const string UPDATE_ROUTE_PATTERN = '*livewire.update';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->routeIs(self::UPDATE_ROUTE_PATTERN)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
