<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Identity\AuthGuards;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser caching of HTML (caching-performance.md section 4.5, ONB-11): a signed-in visitor's page is `private, no-store`, a guest page
 * is `no-cache` without any validator (its nonce and CSRF token are per response). A guest answer that already says `no-store` (private
 * order and token pages, and Livewire's rule for pages with components such as cart and checkout) keeps it, except for a page the guest
 * page cache serves: that one holds nothing personal and Livewire's `no-store` would also block the back/forward cache.
 */
final class HttpCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $response->headers->set('Vary', $this->varyWithEncoding($response));
        $response->headers->remove('ETag');
        $response->headers->remove('Last-Modified');

        $response->headers->set('Cache-Control', $this->cacheControl($response));

        return $response;
    }

    private function cacheControl(Response $response): string
    {
        $current = (string) $response->headers->get('Cache-Control');

        if (Auth::check() || Auth::guard(AuthGuards::STAFF)->check()) {
            return 'private, no-store';
        }

        if (str_contains($current, 'no-store') && ! $response->headers->has(ServeGuestPageCache::STATUS_HEADER)) {
            return $current;
        }

        return 'no-cache, private';
    }

    private function varyWithEncoding(Response $response): string
    {
        return implode(', ', array_unique([...$response->getVary(), 'Accept-Encoding']));
    }
}
