<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use Illuminate\Http\Request;

/**
 * The "reviews with photos" address of a product page (YRM-21): a translated query parameter (URL-42) that only narrows the list. The
 * page no longer links to it, since the review filters change the list in place (URL-75); an old address still opens the filtered
 * list, is never the canonical one (URL-44) and never enters the page cache.
 */
final readonly class ReviewPhotoFilter
{
    public function parameter(string $locale): string
    {
        $names = config()->array('reviews.photos_query');

        return (string) ($names[$locale] ?? $names[config()->string('store_pages.default_locale')]);
    }

    public function isOn(Request $request, string $locale): bool
    {
        return $request->query($this->parameter($locale)) === config()->string('reviews.photos_query_on');
    }
}
