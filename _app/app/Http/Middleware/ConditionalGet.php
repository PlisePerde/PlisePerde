<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Conditional GET for the technical SEO files — sitemaps, robots.txt, llms.txt, the .md mirrors and the product feed (CRW-18):
 * every 200 carries an ETag of its body, and a request that already holds that version gets an empty 304. It is not put on HTML
 * pages: their markup carries a per-request CSP nonce and CSRF token, so a stored copy would not run (see
 * docs/07-seo-geo/crawl-performance.md, "HTML ve 304").
 */
final class ConditionalGet
{
    public function handle(Request $request, Closure $next): Response
    {
        // A HEAD answer is built without its body before this layer sees it, so its ETag would never match the GET one. Build it as a
        // GET, tag it from the real body, then let it be reduced to a HEAD answer again.
        $head = $request->isMethod('HEAD');

        if ($head) {
            $request->setMethod('GET');
        }

        try {
            $response = $next($request);
        } finally {
            if ($head) {
                $request->setMethod('HEAD');
            }
        }

        if (! in_array($request->method(), ['GET', 'HEAD'], true) || $response->getStatusCode() !== 200) {
            return $response;
        }

        if (! $response->headers->has('ETag')) {
            $response->headers->set('ETag', '"'.hash('xxh3', (string) $response->getContent()).'"');
        }

        // A stored copy may be kept but must be revalidated every time (caching-performance.md section 4.5).
        $response->headers->set('Cache-Control', 'no-cache, private');
        $response->isNotModified($request);

        return $head ? $response->prepare($request) : $response;
    }
}
