<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;

/**
 * Laravel trims the last slash of every URL it builds (`trim($root.$path, '/')`). Pages of this site end with a slash, so a link
 * built through `route()` or `url()` used to cost one 301 before it answered. This generator keeps the slash on page addresses and
 * leaves files, webhooks and every non-GET endpoint exactly as before; the rule itself is in TrailingSlashPolicy.
 */
final class SlashedUrlGenerator extends UrlGenerator
{
    /**
     * @param  string  $root
     * @param  string  $path
     * @param  Route|null  $route
     */
    public function format($root, $path, $route = null): string
    {
        $url = parent::format($root, $path, $route);
        $page = '/'.trim($path, '/');

        if ($route instanceof Route && ! in_array('GET', $route->methods(), true)) {
            return $url;
        }

        return app(TrailingSlashPolicy::class)->exempts($page) ? $url : $url.'/';
    }

    /**
     * Laravel checks a signed URL against the request address with its last slash trimmed, but a signed page address is built with
     * the slash (see format()). The signature must be right for the address as it was signed: with the slash a page address has, or
     * without it for a link made before this generator existed. A signature signs one exact string, so accepting either spelling of
     * the same path does not let anything else through.
     *
     * @param  Closure|array<int, string>  $ignoreQuery
     */
    public function hasCorrectSignature(Request $request, $absolute = true, Closure|array $ignoreQuery = []): bool
    {
        if (parent::hasCorrectSignature($request, $absolute, $ignoreQuery)) {
            return true;
        }

        $signature = $request->query('signature');

        if (! is_string($signature) || ! $absolute) {
            return false;
        }

        $path = $request->getPathInfo();
        $url = $request->getSchemeAndHttpHost().$request->getBaseUrl().rtrim($path, '/');
        $url .= app(TrailingSlashPolicy::class)->exempts($path) ? '' : '/';
        $query = collect(explode('&', (string) $request->server->get('QUERY_STRING')))
            ->reject(static fn (string $parameter): bool => $parameter === '' || str_starts_with($parameter, 'signature=') || ($ignoreQuery instanceof Closure ? $ignoreQuery(explode('=', $parameter)[0]) : in_array(explode('=', $parameter)[0], $ignoreQuery, true)))
            ->implode('&');
        $original = rtrim($url.'?'.$query, '?');
        $keys = $this->keyResolver === null ? [] : call_user_func($this->keyResolver);

        return array_any(is_array($keys) ? $keys : [$keys], static fn (mixed $key): bool => hash_equals(hash_hmac('sha256', $original, (string) $key), $signature));
    }
}
