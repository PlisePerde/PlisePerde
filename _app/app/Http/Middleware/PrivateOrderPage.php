<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages reached by a signed or tokened link (guest order pages SPR-26, SPR-28; newsletter, stock alert, unsubscribe, privacy-verify and cart-recovery tokens, ADR 0150): the secret sits in the URL, so the browser must not pass it on in
 * a Referer header, search engines must not index the page and no cache may keep it.
 */
final class PrivateOrderPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
