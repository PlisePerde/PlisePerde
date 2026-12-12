<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Catalog\Listing\ListingItem;
use App\Settings\AppearanceSettings;
use App\ValueObjects\Money;

/**
 * A listing row as the card array x-store.product-card takes (spec 064): the category page and the search results hand over
 * every field the card knows, so no list shows less of a product than another one.
 */
final readonly class ListingCards
{
    public function __construct(private AppearanceSettings $appearance, private ProductBadgeTexts $badgeTexts) {}

    /**
     * @return array<string, mixed>
     */
    public function card(ListingItem $item, bool $notify): array
    {
        $money = static fn (int $minor): Money => Money::ofMinor($minor, $item->currencyCode, 2);

        $isNew = $item->publishedAt > now()->subDays($this->appearance->new_badge_days)->getTimestamp();
        // A running sale says more than "new": the card keeps one badge and shows the sale one by itself.
        $showsNew = $isNew && $item->compareAtMinor === null;

        return [
            'productId' => $item->productId,
            'publicId' => $item->publicId === '' ? null : $item->publicId,
            'name' => $item->name,
            'url' => $item->url,
            'sku' => $item->sku,
            'price' => $item->priceMinor === null ? null : $money($item->priceMinor),
            'compareAt' => $item->compareAtMinor === null ? null : $money($item->compareAtMinor),
            'size' => $item->sizeLabel,
            'fromPrice' => true,
            'image' => $item->image,
            'rating' => $item->ratingCount > 0 ? $item->ratingAverage : null,
            'ratingCount' => $item->ratingCount,
            'extras' => $item->extras,
            'inStock' => $item->inStock,
            'badge' => $showsNew ? $this->badgeTexts->new() : null,
            'badgeVariant' => 'new',
            'notifyUrl' => $notify && ! $item->inStock ? $item->url.'#notify' : null,
            'compare' => true,
        ];
    }
}
