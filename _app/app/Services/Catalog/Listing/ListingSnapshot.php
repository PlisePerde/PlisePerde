<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * The cached listing of one category in one language and zone: every sellable product and the filter values it offers.
 */
final readonly class ListingSnapshot
{
    /**
     * @param  list<ListingItem>  $items  in the category's own order
     * @param  array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>>  $facets
     */
    public function __construct(public array $items, public array $facets) {}

    /**
     * The cache holds plain arrays only: with `cache.serializable_classes` off a persistent store gives objects back as incomplete
     * classes, so a stored object would be built again on every request.
     *
     * @return array{items: list<array<string, mixed>>, facets: array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>>}
     */
    public function toArray(): array
    {
        return ['items' => array_map(static fn (ListingItem $item): array => $item->toArray(), $this->items), 'facets' => $this->facets];
    }

    /**
     * @return self|null null when the value is not one toArray() gave
     */
    public static function fromCache(mixed $value): ?self
    {
        if (! is_array($value) || ! is_array($value['items'] ?? null) || ! is_array($value['facets'] ?? null)) {
            return null;
        }

        /** @var list<array<string, mixed>> $items */
        $items = $value['items'];
        /** @var array<string, list<array{value: string, label: string, hex: string|null, option_ids: list<int>, group_id?: int, group_label?: string, quick?: bool}>> $facets */
        $facets = $value['facets'];

        return new self(array_map(ListingItem::fromArray(...), $items), $facets);
    }
}
