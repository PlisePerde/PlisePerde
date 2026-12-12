<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The page parameter belongs to the language of the address (URL-42): `?sayfa=` on an English list is none of its parameters and
 * would show the first page under an address of its own (a copy of it). It is dropped with a 301 to the address without it (URL-45).
 */
final readonly class ForeignPageParameter
{
    public function __construct(private ListingParams $params) {}

    public function redirect(Request $request, string $locale): ?RedirectResponse
    {
        $query = $request->query();

        // The plain address is the common case and costs nothing; the names of the other languages are only looked up for an address that carries a query.
        if ($query === []) {
            return null;
        }

        $own = $this->params->name('page', $locale);
        $foreign = array_filter(
            array_map(fn (string $code): string => $this->params->name('page', $code), [config()->string('store_pages.default_locale'), ...config()->array('store_pages.prefixed_locales')]),
            static fn (string $name): bool => $name !== $own,
        );
        $cleaned = array_diff_key($query, array_flip($foreign));

        if ($cleaned === $query) {
            return null;
        }

        return new RedirectResponse($request->getSchemeAndHttpHost().$request->getPathInfo().($cleaned === [] ? '' : '?'.http_build_query($cleaned)), 301);
    }
}
