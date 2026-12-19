<?php

declare(strict_types=1);

namespace App\Data\Seo;

/**
 * What the home page graph says about the page beyond its lists (structured-data.md SD-24): the description the SEO panel holds,
 * the share picture (the page's main image and the shop's photo) and when the page last changed. The price range is the
 * shop's own fact (StoreNode). Every value is one the page itself shows or sends; a missing one is left out of the graph.
 */
final readonly class HomeFacts
{
    public function __construct(
        public ?string $description,
        public ?string $image,
        public ?string $imageAlt,
        public ?string $modified,
    ) {}
}
