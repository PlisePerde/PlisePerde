<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Cache\PageCache\PageCacheEligibility;
use App\Services\Cache\PageCache\PageCacheKey;
use App\Services\Cache\PageCache\PageCacheStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers guest storefront pages from the page cache (CRW-16). It sits after the session middleware so a served copy can receive the
 * visitor's own CSRF token; the CSP nonce and its header are set by SecurityHeaders around it.
 */
final readonly class ServeGuestPageCache
{
    public const string STATUS_HEADER = 'X-Page-Cache';

    public function __construct(private PageCacheEligibility $eligibility, private PageCacheKey $keys, private PageCacheStore $store) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->eligibility->allowsRequest($request)) {
            return $next($request);
        }

        $key = $this->keys->for($request);
        $entry = $this->store->get($key);

        if ($entry !== null) {
            $response = new HttpResponse($this->store->body($entry, $request), 200, $entry['headers']);
            $response->headers->set(self::STATUS_HEADER, 'HIT');

            return $response;
        }

        $response = $next($request);

        if ($this->eligibility->allowsStoring($request, $response)) {
            $this->store->put($key, $request, $response);
            $response->headers->set(self::STATUS_HEADER, 'MISS');
        }

        return $response;
    }
}
