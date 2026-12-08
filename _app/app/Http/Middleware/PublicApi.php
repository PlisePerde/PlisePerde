<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Settings\IntegrationSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public read-only API (spec 060): it does not exist while `integrations.public_api_enabled` is off (ADR-0063), answers in
 * the language of `?lang=` and may be read from any origin with GET only (API-04).
 */
final class PublicApi
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app(IntegrationSettings::class)->public_api_enabled, 404);

        $response = $next($request);

        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET');

        if ($response->isSuccessful()) {
            $response->headers->set('Cache-Control', 'public, max-age='.config()->integer('seo.public_api.max_age_seconds'));
        }

        return $response;
    }
}
