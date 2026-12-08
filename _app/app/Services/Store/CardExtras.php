<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;
use App\Settings\AppearanceSettings;

/**
 * What a product card may show besides name and price (K-04): the colours it comes in, a second picture and the making
 * time, each switched in the panel. It reads only what a card list has already loaded: `media` and
 * `variants.fabricOption`.
 */
final readonly class CardExtras
{
    private const int SHOWN_COLOURS = 6;

    public function __construct(private AppearanceSettings $appearance, private MediaForLocale $localized, private ResponsiveImages $images) {}

    /**
     * @return array{colours: list<string>, moreColours: int, secondImage: string|null} plain values, so a cached list can hold them
     */
    public function for(Product $product, string $locale): array
    {
        $colours = $this->appearance->card_swatches_enabled ? $this->colours($product) : [];
        $second = $this->appearance->card_second_image_enabled
            ? $this->images->for($this->localized->ordered($product->getMedia(Product::GALLERY_COLLECTION), $locale)->get(1))
            : null;

        return [
            'colours' => array_slice($colours, 0, self::SHOWN_COLOURS),
            'moreColours' => max(0, count($colours) - self::SHOWN_COLOURS),
            'secondImage' => $second instanceof ResponsiveImage ? $second->url : null,
        ];
    }

    /**
     * @return list<string> one colour per fabric on sale; fewer than two colours say nothing
     */
    private function colours(Product $product): array
    {
        $colours = $product->variants->sortBy(['sort_order', 'id'])
            ->map(static fn (ProductVariant $variant): ?string => $variant->fabricOption?->colour_hex)
            ->filter()->unique()->values()->all();

        return count($colours) > 1 ? array_values(array_map(strval(...), $colours)) : [];
    }
}
