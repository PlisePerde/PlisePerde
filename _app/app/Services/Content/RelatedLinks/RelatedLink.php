<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

/**
 * One related link of a page: what it points to, the anchor text (the target's own name in the page language) and its canonical address.
 */
final readonly class RelatedLink
{
    public function __construct(
        public string $type,
        public int $id,
        public string $name,
        public string $url,
        public string $absoluteUrl,
    ) {}
}
