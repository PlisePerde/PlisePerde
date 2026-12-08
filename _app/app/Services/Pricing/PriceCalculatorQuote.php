<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceRequest;
use App\Enums\PublicationStatus;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Product;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Search\SearchProductCards;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The price calculator of the price calculator page (spec 087): a made-to-measure product and a size in centimetres give the price the
 * shop itself would ask, with the product's default choices. It goes through the one pricing path (validator, rounding, matrix), so
 * the price is never another figure than the product page's.
 */
final readonly class PriceCalculatorQuote
{
    public function __construct(private SearchProductCards $products, private ConfigurationValidator $validator, private PricingService $pricing, private StartingPrice $starting, private ShownPriceResolver $shown, private PriceDisplay $display) {}

    /**
     * The published made-to-measure products, in the catalogue order.
     *
     * @return list<ListingItem>
     */
    public function products(string $locale): array
    {
        $ids = array_values(array_map('intval', DB::table('products')->where('status', PublicationStatus::Published->value)->orderBy('catalog_sort_key')->orderBy('id')->pluck('id')->all()));

        return array_values(array_filter($this->products->for($ids, $locale), static fn (ListingItem $item): bool => $item->minWidthMm !== null));
    }

    /**
     * The shown unit price and the size it was billed at, or null when this product cannot be priced at this size.
     *
     * @return array{shownMinor: int, billedWidthMm: int|null, billedHeightMm: int|null}|null
     */
    public function quote(int $productId, int $widthCm, int $heightCm): ?array
    {
        $product = Product::query()->where('status', PublicationStatus::Published->value)->find($productId);
        $defaults = $product instanceof Product ? $this->starting->configuration($product) : null;

        if ($defaults === null) {
            return null;
        }

        try {
            $configuration = $this->validator->validate(new PriceRequest($defaults->product->id, $defaults->variant->id, $widthCm * 10, $heightCm * 10, $defaults->optionIds(), 1));
            $breakdown = $this->pricing->price($configuration);
        } catch (InvalidConfigurationException|LogicException) {
            return null;
        }

        return ['shownMinor' => $this->shown->forBreakdown($defaults->product, $breakdown, $this->display->zone())->priceMinor, 'billedWidthMm' => $breakdown->billedWidthMm, 'billedHeightMm' => $breakdown->billedHeightMm];
    }
}
