<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Localization\Locales;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The language comes only from the first path segment (YON-12): no browser, IP or cookie detection. A language code that is not
 * active answers 404 on every address under it (URL-07), including the pages whose routes exist for every configured language.
 */
final readonly class SetLocaleFromUrl
{
    public function __construct(private Locales $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        $switchedOff = false;

        try {
            $default = $this->locales->default()->code;
            $first = explode('/', trim($request->getPathInfo(), '/'))[0];
            $active = $this->locales->isActive($first);
            $locale = $first !== $default && $active ? $first : $default;
            $switchedOff = ! $active && in_array($first, config()->array('store_pages.prefixed_locales'), true);

            app()->setLocale($locale);
            // A language that has routes but is switched off has no storefront: none of its addresses answers (CEV-02, SET-07).
            $switchedOff = $locale === $default && in_array($first, config()->array('store_pages.prefixed_locales'), true) && $first !== $default;
        } catch (LogicException|QueryException) {
            // locales table missing or not seeded (database down, error pages): keep the configured locale (ERR-03)
            $switchedOff = false;
        }

        abort_if($switchedOff, 404);

        return $next($request);
    }
}
