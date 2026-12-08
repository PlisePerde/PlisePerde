<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Models\Category;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Store\ListingCards;
use App\Services\Store\StoreNavigation;

/**
 * What the products panel of the main menu may list (ADR-0769): only the category items the header menu holds, each with its own
 * address and name, and for such a category the first cards of its cached listing, in the order of its page.
 */
final readonly class MenuProductPanels
{
    public function __construct(private StoreNavigation $navigation, private ListingCatalog $listings, private ListingCards $cards) {}

    /**
     * The category items of the header menu that list products: shown categories without an own sub-menu, by public id.
     *
     * @return array<string, array{label: string, url: string}>
     */
    public function entries(): array
    {
        $entries = [];

        foreach ($this->navigation->header() as $item) {
            if (($item['category'] ?? null) !== null && ($item['children'] ?? []) === []) {
                $entries[$item['category']] = ['label' => $item['label'], 'url' => $item['url']];
            }
        }

        return $entries;
    }

    /**
     * @return array{id: string, label: string, url: string, cards: list<array<string, mixed>>}|null null for a category the menu does not hold
     */
    public function panel(string $publicId, int $limit, string $locale): ?array
    {
        $entry = $this->entries()[$publicId] ?? null;
        $category = $entry === null ? null : Category::query()->where('public_id', $publicId)->first();

        if ($entry === null || ! $category instanceof Category) {
            return null;
        }

        $items = array_slice($this->listings->snapshot($category, $locale)->items, 0, $limit);

        return [
            'id' => $publicId,
            'label' => $entry['label'],
            'url' => $entry['url'],
            'cards' => array_map(fn ($item): array => $this->cards->card($item, false), $items),
        ];
    }
}
