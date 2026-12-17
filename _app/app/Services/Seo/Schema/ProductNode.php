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
use App\Services\Media\DefaultPictures;
use App\Services\Media\MediaForLocale;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Regions\BaseCurrency;
use App\Services\Seo\OfferPolicies;
use App\Services\Seo\ShareImageResolver;
use App\Services\Store\ProductFactSources;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductParcel;
use App\Services\Store\ProductText;
use App\Services\Store\ProductVideo;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonImmutable;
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
        private ProductVideo $videos,
        private ProductText $text,
        private MediaForLocale $localized,
        private BaseCurrency $baseCurrency,
        private ShareImageResolver $shareImages,
        private BrandPages $brandPages,
        private ProductColours $colours,
        private ProductMaterial $materials,
        private DefaultVariant $defaultVariant,
        private ProductParcel $parcels,
        private ProductFactSources $sources,
        private DefaultPictures $defaults,
        private PlainAmount $amounts,
        private SampleSetFacts $sampleSets,
    ) {}

    /**
     * The how-to videos (how to measure, how to install) as VideoObjects: YouTube cover, player address and the day each was added.
     *
     * @return list<array<string, mixed>>
     */
    private function helpVideoObjects(Product $product, string $name, string $locale): array
    {
        $objects = [];

        foreach ($this->videos->helpVideos($product) as $key => $video) {
            $title = trans("store.help_videos.{$key}", [], $locale);
            $objects[] = array_filter([
                '@type' => 'VideoObject',
                'name' => "{$name}: {$title}",
                'description' => "{$name}: {$title}",
                'thumbnailUrl' => [$video['cover']],
                'uploadDate' => ($video['added_at'] ?? $product->updated_at)?->toIso8601String(),
                'embedUrl' => $video['embed'],
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $objects;
    }

    /**
     * The product video for Google: a YouTube video states its player address, a file its own address; the cover is the YouTube cover
     * or the first picture, and a video without any cover is left out because Google refuses it.
     *
     * @param  list<string>  $images
     * @return array<string, mixed>|null
     */
    private function videoObject(Product $product, string $name, ?string $description, array $images, string $locale): ?array
    {
        $video = $this->videos->for($product);
        $cover = $video['cover'] ?? ($images[0] ?? null);

        if ($video === null || $cover === null) {
            return null;
        }

        return array_filter([
            '@type' => 'VideoObject',
            'name' => trans('store.product_video.player', ['name' => $name], $locale),
            'description' => $this->text->plain($description) ?: $name,
            'thumbnailUrl' => [$cover],
            'uploadDate' => ($product->video_added_at ?? $product->updated_at)?->toIso8601String(),
            $video['kind'] === 'youtube' ? 'embedUrl' : 'contentUrl' => $video['kind'] === 'youtube' ? 'https://'.config()->string('uploads.product_video.embed_host').'/embed/'.$video['id'] : $video['url'],
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  array{count: int, average: string, distribution: array<int, int>}|null  $ratingSummary  approved product reviews only; null means none (SD-15, SD-17)
     * @param  list<array{rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, locale?: string}>  $reviews  the same approved reviews the page shows
     * @param  list<array{question: string, answer: string, author: string, date: string, asked: string, locale: string, helpful: int}>  $questions  the published questions the page shows (SD-53)
     * @return array<string, mixed>
     */
    public function toArray(Product $product, string $name, ?string $description, string $url, string $locale, ?array $ratingSummary, array $reviews, ?ProductVariant $variant = null, array $questions = []): array
    {
        $images = array_values($this->localized->ordered($product->getMedia('gallery'), $locale)
            ->map(fn ($media): string => $this->absolute($media->getFullUrl()))->all());

        // Google asks for an image on every product (merchant listings). A product without a picture of its own is marked up with
        // the default picture its page shows (ADR-0822, DPX-02); without one, with its category's cover.
        if ($images === []) {
            $cover = $this->defaults->product() ?? $this->shareImages->contentImage(SeoTarget::of($product), $locale);
            $images = $cover instanceof Media ? [$this->absolute($cover->getFullUrl())] : [];
        }

        $described = $variant ?? $this->defaultVariant->of($product->id);

        $parcel = $this->parcels->for($product, $variant);
        $keywords = implode(', ', $this->sources->of($product->id, $locale)['tags']);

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
            'countryOfOrigin' => $product->origin_country_code === null ? null : ['@type' => 'Country', 'name' => $product->origin_country_code],
            'weight' => $parcel === null ? null : ['@type' => 'QuantitativeValue', 'value' => $parcel['weight_g'], 'unitCode' => 'GRM'],
            'keywords' => $keywords,
            'gtin' => $described?->gtin,
            'mpn' => $described?->mpn,
            'width' => $this->sizeRange($product, 'min_width_mm', 'max_width_mm'),
            'height' => $this->sizeRange($product, 'min_height_mm', 'max_height_mm'),
            'mainEntityOfPage' => ['@id' => $url.'#webpage'],
        ], static fn (mixed $value): bool => ! in_array($value, [null, '', []], true)) + $this->sampleSets->of($product, $locale);

        $videos = array_values(array_filter([
            $this->videoObject($product, $name, $description, $images, $locale),
            ...$this->helpVideoObjects($product, $name, $locale),
        ]));

        if ($videos !== []) {
            $item['video'] = count($videos) === 1 ? $videos[0] : $videos;
        }

        $offer = $this->offer($product, $url, $variant, $locale);

        if ($offer !== null) {
            $item['offers'] = $offer;
        }

        if ($ratingSummary !== null && $reviews !== []) {
            $item['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $ratingSummary['average'], 'reviewCount' => $ratingSummary['count'], 'bestRating' => '5', 'worstRating' => '1'];
            $item['review'] = array_map(fn (array $review): array => array_filter([
                '@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $review['author']], 'datePublished' => CarbonImmutable::parse($review['date'], 'UTC')->toIso8601String(),
                'inLanguage' => isset($review['locale']) ? $this->context->languageTag($review['locale']) : null,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => (string) $review['rating'], 'bestRating' => '5', 'worstRating' => '1'],
                'name' => $review['title'], 'reviewBody' => $review['body'],
            ], static fn (mixed $value): bool => $value !== null), $reviews);
        }

        if ($questions !== []) {
            $item['subjectOf'] = $this->questions($questions);
        }

        return $item;
    }

    /**
     * The customer questions of the page, each with the shop's one answer, bound to the product through subjectOf (SD-53). Not QAPage,
     * which Google rules out for a product page with several questions, and not FAQPage, which comes only from the SEO panel's list.
     *
     * @param  list<array{question: string, answer: string, author: string, date: string, asked: string, locale: string, helpful: int}>  $questions
     * @return list<array<string, mixed>>
     */
    private function questions(array $questions): array
    {
        return array_map(fn (array $question): array => [
            '@type' => 'Question',
            'name' => $question['question'],
            'inLanguage' => $this->context->languageTag($question['locale']),
            'author' => ['@type' => 'Person', 'name' => $question['author']],
            'dateCreated' => $question['asked'],
            'answerCount' => 1,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $question['answer'],
                'inLanguage' => $this->context->languageTag($question['locale']),
                'author' => ['@id' => $this->context->organizationId()],
                'dateCreated' => $question['date'],
                'upvoteCount' => $question['helpful'],
            ],
        ], $questions);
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
    private function offer(Product $product, string $url, ?ProductVariant $variant, string $locale): ?array
    {
        $breakdown = $this->prices->forVariant($product, $variant);

        if (! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $zone = $this->display->zone();
        $withTax = $this->display->includesTax($zone, $product) && $this->display->taxOf(100, $product, $zone) !== null;
        $shown = $this->shownPrices->forBreakdown($product, $breakdown, $zone);
        $currency = $this->display->currencyCode($zone);
        // The amount and currency stand in the specification too, so a free offer (a sample set) reads as "0.00 TRY" there as well.
        $specification = ['@type' => 'UnitPriceSpecification', 'price' => $this->plainAmount($shown->priceMinor, $currency), 'priceCurrency' => $currency, 'valueAddedTaxIncluded' => $withTax];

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
            'availability' => $this->availabilityUrl($product, $variant),
            'seller' => ['@id' => $this->context->organizationId()],
            'shippingDetails' => $this->policies->shipping($product, $shown->netMinor, $variant),
            'hasMerchantReturnPolicy' => $this->policies->returnPolicy($product),
            'warranty' => $this->warranty($product),
            'eligibleQuantity' => $this->sampleSets->eligibleQuantity($product, $locale),
        ], static fn (mixed $value): bool => $value !== null);
    }

    private function availabilityUrl(Product $product, ?ProductVariant $variant): string
    {
        return match (true) {
            ! $this->availability->isInStock($product, $variant) => 'https://schema.org/OutOfStock',
            $this->availability->isLowStock($product, $variant) => 'https://schema.org/LimitedAvailability',
            default => 'https://schema.org/InStock',
        };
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
     * The warranty promises of the offer: one per component of the product with its own term, the same terms the page lists (LEG-02-0115).
     *
     * @return list<array<string, mixed>>|null one promise per component, each with its own term
     */
    private function warranty(Product $product): ?array
    {
        $promises = array_map(fn (array $row): array => [
            '@type' => 'WarrantyPromise',
            'name' => (string) __('warranty_terms.components.'.$row['component']->value),
            'durationOfWarranty' => ['@type' => 'QuantitativeValue', 'value' => $row['months'], 'unitCode' => 'MON'],
        ], $this->extras->warrantyTerms($product));

        return $promises === [] ? null : $promises;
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
        return $this->amounts->of($minor, $currencyCode);
    }
}
