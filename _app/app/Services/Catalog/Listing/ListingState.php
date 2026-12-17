<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * The parsed, canonical state of a category listing: what the URL means once unknown or malformed input is dropped.
 * Option values are the visitor-language slugs from the URL; the catalog maps them to options later.
 */
final readonly class ListingState
{
    public const array OPTION_FACETS = ['color', 'light', 'mechanism', 'fabric', 'mounting', 'features'];

    /**
     * @param  array<string, list<string>>  $values  facet => sorted, unique slugs
     */
    public function __construct(
        public array $values = [],
        public ?int $minMinor = null,
        public ?int $maxMinor = null,
        public bool $inStock = false,
        public bool $onSale = false,
        public int $minRating = 0,
        public ?int $widthMm = null,
        public ?int $heightMm = null,
        public string $sort = 'recommended',
        public int $page = 1,
    ) {}

    /**
     * @return list<string>
     */
    public function selected(string $facet): array
    {
        return $this->values[$facet] ?? [];
    }

    /**
     * Whether any filter is active; the sort and the page are not filters.
     */
    public function hasFilters(): bool
    {
        foreach (self::OPTION_FACETS as $facet) {
            if ($this->selected($facet) !== []) {
                return true;
            }
        }

        return $this->minMinor !== null || $this->maxMinor !== null || $this->inStock || $this->onSale || $this->minRating > 0 || $this->widthMm !== null || $this->heightMm !== null;
    }

    public function isDefaultSort(): bool
    {
        return $this->sort === config()->string('listing.default_sort');
    }

    public function activeFilterCount(): int
    {
        $count = 0;

        foreach (self::OPTION_FACETS as $facet) {
            $count += count($this->selected($facet));
        }

        return $count + (int) ($this->minMinor !== null || $this->maxMinor !== null) + (int) $this->inStock + (int) $this->onSale + (int) ($this->minRating > 0) + (int) ($this->widthMm !== null || $this->heightMm !== null);
    }

    public function withPage(int $page): self
    {
        return new self($this->values, $this->minMinor, $this->maxMinor, $this->inStock, $this->onSale, $this->minRating, $this->widthMm, $this->heightMm, $this->sort, max(1, $page));
    }

    /**
     * The same state with other stock, sale and rating limits; the panel uses it to count what a flag would leave (spec 096).
     */
    public function withFlags(bool $inStock, bool $onSale, int $minRating): self
    {
        return new self($this->values, $this->minMinor, $this->maxMinor, $inStock, $onSale, $minRating, $this->widthMm, $this->heightMm, $this->sort, $this->page);
    }

    /**
     * @param  list<string>  $picked
     */
    public function withValues(string $facet, array $picked): self
    {
        $values = $this->values;

        if ($picked === []) {
            unset($values[$facet]);
        } else {
            $values[$facet] = $picked;
        }

        return new self($values, $this->minMinor, $this->maxMinor, $this->inStock, $this->onSale, $this->minRating, $this->widthMm, $this->heightMm, $this->sort, $this->page);
    }
}
