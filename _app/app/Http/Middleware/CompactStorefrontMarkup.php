<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Store\Markup\StorefrontMarkupCompactor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hands every finished storefront page to the markup compactor before the guest page cache keeps it (ADR-0824). Only whole HTML
 * pages of the storefront layout are touched; Livewire updates, files, JSON and the panels pass through as they are.
 */
final readonly class CompactStorefrontMarkup
{
    public function __construct(private StorefrontMarkupCompactor $compactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config()->boolean('store.compact_markup') || ! $response instanceof HttpResponse || ! $request->isMethod('GET')) {
            return $response;
        }

        $content = $response->getContent();

        if (! is_string($content) || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html') || ! str_contains($content, 'data-page-type=')) {
            return $response;
        }

        $response->setContent($this->compactor->compact($content));

        return $response;
    }
}
