<?php

declare(strict_types=1);

namespace App\Services\Api;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Slug;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\Schema\ProductNode;
use App\Services\Store\ProductLeadTime;
use App\Services\Store\ProductText;
use Illuminate\Contracts\Pagination\CursorPaginator;

/**
 * What the public read-only API says about the catalogue (spec 060): only published pages that are indexable in the asked
 * language, priced and stock-checked by the same services as the page, the JSON-LD and the Merchant feed (API-03). No
 * internal id, cost, supplier, stock count or personal data (API-05).
 */
final readonly class PublicCatalog
{
    public function __construct(
        private ContentAlternates $alternates,
        private ContentUrl $urls,
        private StartingPrice $prices,
        private ShownPriceResolver $shownPrices,
        private PriceDisplay $display,
        private ProductAvailability $availability,
        private ProductText $text,
        private ProductNode $productNode,
    ) {}

    /**
     * @return array{data: list<array<string, mixed>>, next_cursor: string|null}
     */
    public function products(string $locale, int $perPage): array
    {
        // Ordered by the public identifier, so the cursor never carries an internal id (API-02).
        $page = Product::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('public_id')->cursorPaginate($perPage);

        return ['data' => $this->listed($page, fn (Product $product): ?array => $this->product($product, $locale)), 'next_cursor' => $page->nextCursor()?->encode()];
    }

    /**
     * One published product by its public id; null when there is none to show in the language.
     *
     * @return array<string, mixed>|null
     */
    public function published(string $publicId, string $locale): ?array
    {
        $product = Product::query()->with('translations')->where('public_id', $publicId)->where('status', PublicationStatus::Published)->first();

        return $product instanceof Product ? $this->product($product, $locale) : null;
    }

    /**
     * @return array<string, mixed>|null null when the product has no public page in the language
     */
    public function product(Product $product, string $locale): ?array
    {
        $slug = $this->slug('product_id', $product->id, $locale);

        if ($slug === null || ! $this->alternates->ready($product, $locale)) {
            return null;
        }

        $variants = [];

        foreach (ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active->value)->orderBy('sort_order')->orderBy('id')->get() as $variant) {
            $price = $this->price($product, $variant);

            if ($price !== null) {
                $variants[] = ['sku' => $variant->sku_key, 'price' => $price, 'availability' => $this->availability->isInStock($product, $variant) ? 'in_stock' : 'out_of_stock'];
            }
        }

        return [
            'id' => $product->public_id,
            'name' => (string) $product->translated('name', $locale),
            'url' => $this->urls->absolute($slug, $locale),
            'description' => $this->text->short($product, $locale),
            'brand' => $this->productNode->brandOf($product),
            'price' => $this->price($product, null),
            'availability' => $this->availability->isInStock($product) ? 'in_stock' : 'out_of_stock',
            'lead_time_days' => $product->production_lead_days,
            'lead_time_days_min' => app(ProductLeadTime::class)->of($product)['min'] ?? null,
            'variants' => $variants,
        ];
    }

    /**
     * @return array{data: list<array<string, mixed>>, next_cursor: string|null}
     */
    public function categories(string $locale, int $perPage): array
    {
        $page = Category::query()->with('translations')->where('status', PublicationStatus::Published)->orderBy('public_id')->cursorPaginate($perPage);

        return ['data' => $this->listed($page, function (Category $category) use ($locale): ?array {
            $slug = $this->slug('category_id', $category->id, $locale);

            if ($slug === null || ! $this->alternates->ready($category, $locale)) {
                return null;
            }

            $parent = $category->parent_id === null ? null : Category::query()->find($category->parent_id);

            return [
                'id' => $category->public_id,
                'name' => (string) $category->translated('name', $locale),
                'url' => $this->urls->absolute($slug, $locale),
                'parent_id' => $parent?->public_id,
            ];
        }), 'next_cursor' => $page->nextCursor()?->encode()];
    }

    /**
     * The shown price in minor units with its currency and VAT mode, never a decimal number.
     *
     * @return array{amount_minor: int, currency_code: string, vat_included: bool}|null
     */
    private function price(Product $product, ?ProductVariant $variant): ?array
    {
        $breakdown = $this->prices->forVariant($product, $variant);

        if (! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $zone = $this->display->zone();

        return [
            'amount_minor' => $this->shownPrices->forNet($product, $breakdown->unitNetMinor, $zone)->priceMinor,
            'currency_code' => $this->display->currencyCode($zone),
            'vat_included' => $this->display->includesTax($zone, $product) && $this->display->taxOf(100, $product, $zone) !== null,
        ];
    }

    private function slug(string $column, int $id, string $locale): ?string
    {
        $slug = Slug::query()->where($column, $id)->where('locale', $locale)->value('slug');

        return is_string($slug) ? $slug : null;
    }

    /**
     * @template TModel of Product|Category
     *
     * @param  CursorPaginator<int, TModel>  $page
     * @param  \Closure(TModel): (array<string, mixed>|null)  $row
     * @return list<array<string, mixed>>
     */
    private function listed(CursorPaginator $page, \Closure $row): array
    {
        $rows = [];

        foreach ($page->items() as $model) {
            $entry = $row($model);

            if ($entry !== null) {
                $rows[] = $entry;
            }
        }

        return $rows;
    }
}
