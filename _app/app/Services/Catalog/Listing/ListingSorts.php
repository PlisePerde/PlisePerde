<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Settings\CatalogSettings;

/**
 * The sort choices the lists offer, in the shop's order (P-04). The default sort is always first; an old address that
 * names a choice no longer offered still sorts that way.
 */
final readonly class ListingSorts
{
    public function __construct(private CatalogSettings $settings) {}

    /**
     * @return list<string> sort keys of `listing.sorts`
     */
    public function offered(): array
    {
        $known = array_values(array_map(strval(...), config()->array('listing.sorts')));
        $default = config()->string('listing.default_sort');
        $chosen = array_values(array_intersect($this->settings->listing_sorts, $known));

        return array_values(array_unique([$default, ...($chosen === [] ? $known : $chosen)]));
    }
}
