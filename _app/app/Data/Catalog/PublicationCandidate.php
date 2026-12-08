<?php

declare(strict_types=1);

namespace App\Data\Catalog;

use App\Models\Product;

/**
 * A product as it would be after the save: the row attributes plus the values that live in other tables, so the publication
 * conditions judge what is about to be written, not what is stored now.
 */
final readonly class PublicationCandidate
{
    /**
     * @param  list<int>  $categoryIds
     */
    public function __construct(
        public Product $product,
        public ?string $defaultName,
        public ?string $defaultSlug,
        public ?string $defaultDescription,
        public array $categoryIds,
        public ?int $primaryCategoryId,
        public int $galleryCount,
    ) {}
}
