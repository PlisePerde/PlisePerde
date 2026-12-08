<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use Illuminate\Http\Request;

/**
 * The "reviews with photos" filter of a product page (YRM-21): a translated query parameter (URL-42) that only narrows the list. The
 * filtered address is never the canonical one (URL-44).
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

    /**
     * @return string the product address with the filter switched on or off, pointing at the reviews tab
     */
    public function url(string $productUrl, string $locale, bool $on): string
    {
        $query = $on ? '?'.$this->parameter($locale).'='.config()->string('reviews.photos_query_on') : '';

        return $productUrl.$query.'#reviews';
    }
}
