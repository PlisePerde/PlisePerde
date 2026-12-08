<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Seo\NotFoundRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hands every storefront 404 to the recorder after the response has been sent, so counting never slows a visitor (SEO-43).
 */
final readonly class RecordNotFound
{
    public function __construct(private NotFoundRecorder $recorder) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($response->getStatusCode() === 404) {
            $this->recorder->record($request);
        }
    }
}
