<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ShownPrice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\Colours\ProductColours;
use App\Services\Catalog\DefaultVariant;
use App\Services\Catalog\ProductMaterial;
use App\Services\Content\BrandPages;
use App\Services\Media\MediaForLocale;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Regions\BaseCurrency;
use App\Services\Seo\OfferPolicies;
use App\Services\Seo\ShareImageResolver;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductText;
use App\Services\Warranty\ProductWarranty;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * One `Product` with one `Offer` (SD-29), built from the same price, stock and gallery services the page uses (SD-08, §5.1).
 */
final readonly class ProductNode
{
    public function __construct(
        private SchemaContext $context,
        private GeneralSettings $general,
        private SeoSettings $seo,
        private StartingPrice $prices,
        private ShownPriceResolver $shownPrices,
        private PriceDisplay $display,
        private ProductAvailability $availability,
        private OfferPolicies $policies,
        private ProductPageExtras $extras,
        private ProductText $text,
        private MediaForLocale $localized,
        private BaseCurrency $baseCurrency,
        private ProductWarranty $warranties,
        private ShareImageResolver $shareImages,
        private BrandPages $brandPages,
        private ProductColours $colours,
        private ProductMaterial $materials,
        private DefaultVariant $defaultVariant,
    ) {}

    /**
     * @param  array{count: int, average: string, distribution: array<int, int>}|null  $ratingSummary  approved product reviews only; null means none (SD-15, SD-17)
     * @param  list<array{rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, locale?: string}>  $reviews  the same approved reviews the page shows
     * @return array<string, mixed>
     */
    public function toArray(Product $product, string $name, ?string $description, string $url, string $locale, ?array $ratingSummary, array $reviews, ?ProductVariant $variant = null): array
    {
        $images = array_values($this->localized->ordered($product->getMedia('gallery'), $locale)
            ->map(fn ($media): string => $this->absolute($media->getFullUrl()))->all());

        // A product without a picture of its own shows its category's cover: Google asks for an image on every product (merchant listings).
        if ($images === []) {
            $cover = $this->shareImages->contentImage(SeoTarget::of($product), $locale);
            $images = $cover instanceof Media ? [$this->absolute($cover->getFullUrl())] : [];
        }

        $described = $variant ?? $this->defaultVariant->of($product->id);

        $item = array_filter([
            '@type' => 'Product',
            '@id' => $url.'#product',
            'name' => $name,
            'url' => $url,
            'description' => $this->text->plain($description),
            'image' => $images,
            'sku' => $variant instanceof ProductVariant ? $variant->sku_key : $this->extras->sku($product),
            'brand' => array_filter(['@type' => 'Brand', 'name' => $this->brandOf($product), 'url' => $this->brandPages->linkFor($product->brand, $locale)['url'] ?? null]),
            // Written only from data somebody entered; a product without it says nothing (ADR-0753).
            'color' => $this->colours->label($this->colours->forVariant($product, $described), $locale),
            'material' => $this->materials->for($product, $locale, $described),
            'gtin' => $described?->gtin,
            'mpn' => $described?->mpn,
            'width' => $this->sizeRange($product, 'min_width_mm', 'max_width_mm'),
            'height' => $this->sizeRange($product, 'min_height_mm', 'max_height_mm'),
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ], static fn (mixed $value): bool => ! in_array($value, [null, '', []], true));

        $offer = $this->offer($product, $url, $variant);

        if ($offer !== null) {
            $item['offers'] = $offer;
        }

        if ($ratingSummary !== null && $reviews !== []) {
            $item['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $ratingSummary['average'], 'reviewCount' => $ratingSummary['count'], 'bestRating' => '5', 'worstRating' => '1'];
            $item['review'] = array_map(fn (array $review): array => array_filter([
                '@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $review['author']], 'datePublished' => $review['date'],
                'inLanguage' => isset($review['locale']) ? $this->context->languageTag($review['locale']) : null,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string) $review['rating'], 'bestRating' => '5', 'worstRating' => '1'],
                'name' => $review['title'], 'reviewBody' => $review['body'],
            ], static fn (mixed $value): bool => $value !== null), $reviews);
        }

        return $item;
    }

    /**
     * The product's own brand when the editor wrote one, otherwise the shop's brand (§5.1).
     */
    public function brandOf(Product $product): string
    {
        $brand = trim((string) $product->brand);

        return $brand !== '' ? $brand : $this->general->brand_name;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function offer(Product $product, string $url, ?ProductVariant $variant): ?array
    {
        $breakdown = $this->prices->forVariant($product, $variant);

        if (! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $zone = $this->display->zone();
        $withTax = $this->display->includesTax($zone, $product) && $this->display->taxOf(100, $product, $zone) !== null;
        $shown = $this->shownPrices->forBreakdown($product, $breakdown, $zone);
        $currency = $this->display->currencyCode($zone);
        $specification = ['@type' => 'UnitPriceSpecification', 'valueAddedTaxIncluded' => $withTax];

        return array_filter([
            '@type' => 'Offer',
            'url' => $url,
            'priceCurrency' => $currency,
            'price' => $this->plainAmount($shown->priceMinor, $currency),
            'priceValidUntil' => $this->validUntil($shown, $currency),
            'itemCondition' => 'https://schema.org/NewCondition',
            'priceSpecification' => $shown->compareAtMinor === null ? $specification : [
                $specification,
                ['@type' => 'UnitPriceSpecification', 'priceType' => 'https://schema.org/StrikethroughPrice', 'price' => $this->plainAmount($shown->compareAtMinor, $currency), 'priceCurrency' => $currency, 'valueAddedTaxIncluded' => $withTax],
            ],
            // Made-to-measure and stocked goods are either sellable now or not; the shop has no pre-order or back-order state.
            'availability' => $this->availability->isInStock($product, $variant) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'seller' => ['@id' => $this->context->organizationId()],
            'shippingDetails' => $this->policies->shipping($product, $shown->netMinor, $variant),
            'hasMerchantReturnPolicy' => $this->policies->returnPolicy($product),
            'warranty' => $this->warranty($product),
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * The sizes a made-to-measure product is produced in, in centimetres; the millimetres are written without a float.
     *
     * @return array<string, mixed>|null
     */
    private function sizeRange(Product $product, string $from, string $to): ?array
    {
        $min = $product->type->requiresDimensions() ? $product->measure($from) : null;
        $max = $product->type->requiresDimensions() ? $product->measure($to) : null;
        $centimetres = static fn (int $mm): string => intdiv($mm, 10).($mm % 10 === 0 ? '' : '.'.($mm % 10));

        return $min === null || $max === null ? null : ['@type' => 'QuantitativeValue', 'minValue' => $centimetres($min), 'maxValue' => $centimetres($max), 'unitCode' => 'CMT'];
    }

    /**
     * The warranty promise of the offer: the shortest period every component of the product has (LEG-02-0115).
     *
     * @return array<string, mixed>|null
     */
    private function warranty(Product $product): ?array
    {
        $months = $this->warranties->shortestMonths($product->id);

        return $months === null ? null : ['@type' => 'WarrantyPromise', 'durationOfWarranty' => ['@type' => 'QuantitativeValue', 'value' => $months, 'unitCode' => 'MON']];
    }

    /**
     * The end of a running campaign; for a price converted from the exchange rate only until the day after today, because the
     * next daily rate update may change it (also while the rate is stale); otherwise `seo.price_valid_days` ahead (SD-14).
     */
    private function validUntil(ShownPrice $shown, string $currency): string
    {
        if ($shown->endsAt !== null) {
            return Carbon::parse($shown->endsAt, 'UTC')->toDateString();
        }

        return now()->addDays($this->baseCurrency->is($currency) ? $this->seo->price_valid_days : 1)->toDateString();
    }

    private function absolute(string $url): string
    {
        return str_starts_with($url, 'http') ? $url : $this->context->site().'/'.ltrim($url, '/');
    }

    /**
     * A minor amount as schema.org wants it ("1234.50"): integer maths on the currency's own exponent, never a float.
     */
    private function plainAmount(int $minor, string $currencyCode): string
    {
        // The shop's one exponent lookup, shared with the money formatting of the same page.
        $exponent = $this->baseCurrency->exponentOf($currencyCode);
        $digits = str_pad((string) abs($minor), $exponent + 1, '0', STR_PAD_LEFT);
        $plain = $exponent === 0 ? $digits : substr($digits, 0, -$exponent).'.'.substr($digits, -$exponent);

        return ($minor < 0 ? '-' : '').$plain;
    }
}
