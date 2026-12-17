<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Zone;
use App\Services\Cart\FabricSamples;
use App\Services\Pricing\PriceDisplay;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\ContentUrl;
use App\Services\Shipping\ProductShipping;
use Illuminate\Support\Facades\DB;

/**
 * What a sample set's Product node says beyond any product (ADR-0834, SD-57): that its fabrics are free and travel free, how many it
 * holds and how many an order may take, the category it belongs to, the made-to-measure products its fabrics are sold as and the
 * free sample service it is part of. Every value comes from the settings and the catalogue, so a changed setting changes the markup;
 * free shipping is said only for a zone the sample envelope reaches.
 */
final readonly class SampleSetFacts
{
    public function __construct(
        private FabricSamples $samples,
        private ContentUrl $urls,
        private PlainAmount $amounts,
        private BaseCurrency $currency,
        private ProductShipping $productShipping,
        private PriceDisplay $display,
    ) {}

    /**
     * Keys to add to the Product node; empty for any other product.
     *
     * @return array<string, mixed>
     */
    public function of(Product $product, string $locale): array
    {
        if ($product->type !== ProductType::FabricSample) {
            return [];
        }

        $fabrics = $this->fabrics($product);

        return array_filter([
            'category' => $this->categoryName($product, $locale),
            'additionalProperty' => $this->properties(count($fabrics), $locale),
            'isRelatedTo' => [...$this->products($fabrics, $locale), ...$this->service($locale)],
        ], static fn (mixed $value): bool => ! in_array($value, [null, '', []], true));
    }

    /**
     * The offer is good for as many fabrics as one order may take (samples.max); none while no limit is set.
     *
     * @return array<string, mixed>|null
     */
    public function eligibleQuantity(Product $product, string $locale): ?array
    {
        $max = $this->samples->maxPerOrder();

        return $product->type !== ProductType::FabricSample || $max === null ? null
            : ['@type' => 'QuantitativeValue', 'maxValue' => $max, 'unitText' => $this->word('unit', $locale)];
    }

    /**
     * @return list<Option>
     */
    private function fabrics(Product $product): array
    {
        return array_values(ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active)->whereNotNull('fabric_option_id')
            ->with('fabricOption.sourceProduct.translations')->orderBy('sort_order')->orderBy('id')->get()
            ->map(static fn (ProductVariant $variant): ?Option => $variant->fabricOption)->filter()->all());
    }

    /**
     * One label of the `samples.schema` group in the page's language.
     */
    private function word(string $key, string $locale): string
    {
        $label = trans("samples.schema.{$key}", [], $locale);

        return is_string($label) ? $label : $key;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function properties(int $fabricCount, string $locale): array
    {
        $fee = $this->samples->feeMinor();
        $max = $this->samples->maxPerOrder();
        $free = $this->word('free', $locale);
        $code = $this->currency->code();
        $property = fn (string $key, int|string|null $value): ?array => $value === null ? null
            : ['@type' => 'PropertyValue', 'name' => $this->word($key, $locale), 'value' => $value];

        return array_values(array_filter([
            $property('fabric_count', $fabricCount > 0 ? $fabricCount : null),
            $property('max_per_order', $max),
            $property('fee', match (true) {
                $fee === null => null,
                $fee === 0 => $free,
                default => $this->amounts->of($fee, $code).' '.$code,
            }),
            $property('shipping', $this->shipsFree() ? $free : null),
        ]));
    }

    /**
     * Free shipping is stated only where the sample envelope reaches the visitor's zone and costs nothing there.
     */
    private function shipsFree(): bool
    {
        $zone = $this->display->zone();

        return $zone instanceof Zone && $this->productShipping->sampleEnvelopeFee($zone) === 0;
    }

    private function categoryName(Product $product, string $locale): ?string
    {
        $name = DB::table('category_product')->join('categories', 'categories.id', '=', 'category_product.category_id')
            ->join('category_translations', static fn ($join) => $join->on('category_translations.category_id', '=', 'categories.id')->where('category_translations.locale', '=', $locale))
            ->where('category_product.product_id', $product->id)->where('categories.status', PublicationStatus::Published->value)
            ->orderByDesc('category_product.is_primary')->orderBy('categories.id')->value('category_translations.name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * The published made-to-measure products the set's fabrics are sold as, once each, in the set's order.
     *
     * @param  list<Option>  $fabrics
     * @return list<array<string, mixed>>
     */
    private function products(array $fabrics, string $locale): array
    {
        $related = [];

        foreach ($fabrics as $fabric) {
            $product = $fabric->sourceProduct;

            if ($product === null || isset($related[$product->id]) || $product->status !== PublicationStatus::Published) {
                continue;
            }

            $slug = DB::table('slugs')->where('product_id', $product->id)->where('locale', $locale)->value('slug');
            $name = $product->translated('name', $locale);

            if (is_string($slug) && is_string($name)) {
                $url = $this->urls->absolute($slug, $locale);
                $related[$product->id] = ['@type' => 'Product', '@id' => $url.'#product', 'name' => $name, 'url' => $url];
            }
        }

        return array_values($related);
    }

    /**
     * The free sample service page's Service node (the page marks it up under `#service`).
     *
     * @return list<array<string, mixed>>
     */
    private function service(string $locale): array
    {
        $pageId = DB::table('service_offerings')->where('offering_key', 'sample')->value('page_id');
        $page = $pageId === null ? null : DB::table('pages')->join('page_translations', 'page_translations.page_id', '=', 'pages.id')
            ->join('slugs', static fn ($join) => $join->on('slugs.page_id', '=', 'pages.id')->where('slugs.locale', '=', $locale))
            ->where('pages.id', $pageId)->where('pages.status', PublicationStatus::Published->value)->where('page_translations.locale', $locale)
            ->first(['page_translations.title', 'slugs.slug']);

        if ($page === null) {
            return [];
        }

        $url = $this->urls->absolute((string) $page->slug, $locale);

        return [['@type' => 'Service', '@id' => $url.'#service', 'name' => (string) $page->title, 'url' => $url]];
    }
}
