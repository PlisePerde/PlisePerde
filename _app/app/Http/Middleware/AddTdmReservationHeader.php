<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Seo\ContentSignals;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every page carries the `tdm-reservation` header while the content signals are switched on (ai-llm.md AI-23): the same value as
 * `/.well-known/tdmrep.json`, for crawlers that read the header of the page they fetch. Nothing is sent while the setting is off.
 */
final readonly class AddTdmReservationHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only content that was actually served is reserved: a refused or failed request has nothing to mine and reads no setting.
        if (! $request->isMethodSafe() || ! $response->isSuccessful()) {
            return $response;
        }

        // A page that needs no database (the offline fallback) stays up while the settings cannot be read; it then carries no header.
        $reservation = rescue(static function (): ?string {
            $signals = app(ContentSignals::class);

            return $signals->isEnabled() ? (string) $signals->tdmReservation() : null;
        }, null, false);

        if ($reservation !== null) {
            $response->headers->set(ContentSignals::TDM_HEADER, $reservation);
        }

        return $response;
    }
}
