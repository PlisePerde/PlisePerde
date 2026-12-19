<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Cache\PageCache\PageCacheEligibility;
use App\Services\Cache\PageCache\PageCacheKey;
use App\Services\Cache\PageCache\PageCacheStore;
use App\Services\Cart\CartCountMarkup;
use App\Services\Cart\CurrentCart;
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

    public function __construct(private PageCacheEligibility $eligibility, private PageCacheKey $keys, private PageCacheStore $store, private CurrentCart $cart, private CartCountMarkup $cartCount) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->eligibility->allowsRequest($request)) {
            return $next($request);
        }

        $withCart = $this->cart->isNamed();
        $key = $this->keys->for($request);
        $entry = $this->store->get($key);

        if ($entry !== null && ! ($withCart && $entry['cart'])) {
            $body = $this->cartCount->fill($this->store->body($entry, $request), $withCart ? $this->cart->count() : 0);
            $response = new HttpResponse($body, 200, $entry['headers']);
            $response->headers->set(self::STATUS_HEADER, 'HIT');

            return $response;
        }

        // What one visitor's cart drew is never kept for another: only a guest without a cart fills the cache.
        if ($withCart) {
            return $next($request);
        }

        $request->attributes->set(CartCountMarkup::MARKERS_ATTRIBUTE, true);
        $response = $next($request);
        $request->attributes->remove(CartCountMarkup::MARKERS_ATTRIBUTE);

        if ($this->eligibility->allowsStoring($request, $response)) {
            $this->store->put($key, $request, $response);
            $response->headers->set(self::STATUS_HEADER, 'MISS');
        }

        $content = $response->getContent();

        if (is_string($content) && $this->cartCount->isMarked($content)) {
            $response->setContent($this->cartCount->fill($content, 0));
        }

        return $response;
    }
}
