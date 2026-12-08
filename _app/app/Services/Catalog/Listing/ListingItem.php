<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Data\Media\ResponsiveImage;

/**
 * One product of a category as the listing needs it: card data plus everything a filter or sort reads.
 * Built once per category, language and zone, then cached; filtering and counting run over these rows in memory.
 */
final readonly class ListingItem
{
    /**
     * @param  list<int>  $optionIds  active option ids of the product (facet matching)
     * @param  int|null  $compareAtMinor  the honest struck-through price of a running sale (KMP-46…KMP-52), shown in the same VAT mode as the price
     */
    public function __construct(
        public int $productId,
        public string $name,
        public string $url,
        public ?int $priceMinor,
        public string $currencyCode,
        public bool $inStock,
        public bool $onSale,
        public float $ratingAverage,
        public int $ratingCount,
        public int $publishedAt,
        public int $position,
        public int $soldQuantity,
        public ?int $minWidthMm,
        public ?int $maxWidthMm,
        public ?int $minHeightMm,
        public ?int $maxHeightMm,
        public array $optionIds,
        public ?int $compareAtMinor = null,
        public ?ResponsiveImage $image = null,
        public ?string $sku = null,
        public string $publicId = '',
        public ?string $sizeLabel = null,
        /** @var array{colours?: list<string>, moreColours?: int, secondImage?: string|null} */
        public array $extras = [],
        /** @var list<array{id: int, family: string, hex: string, sort: int}> active, named colours the product is offered in (colour filter) */
        public array $colours = [],
    ) {}

    /**
     * The same row at another place of a list: the search results keep their ranking as the "recommended" order.
     */
    public function atPosition(int $position): self
    {
        return new self($this->productId, $this->name, $this->url, $this->priceMinor, $this->currencyCode, $this->inStock, $this->onSale, $this->ratingAverage, $this->ratingCount, $this->publishedAt, $position, $this->soldQuantity, $this->minWidthMm, $this->maxWidthMm, $this->minHeightMm, $this->maxHeightMm, $this->optionIds, $this->compareAtMinor, $this->image, $this->sku, $this->publicId, $this->sizeLabel, $this->extras, $this->colours);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        // The cache holds plain arrays only, so the picture is unpacked too.
        return [...get_object_vars($this), 'image' => $this->image instanceof ResponsiveImage ? get_object_vars($this->image) : null];
    }

    /**
     * @param  array<string, mixed>  $row  what toArray() gave
     */
    public static function fromArray(array $row): self
    {
        if (is_array($row['image'] ?? null)) {
            $row['image'] = new ResponsiveImage(...$row['image']);
        }

        return new self(...$row);
    }
}
