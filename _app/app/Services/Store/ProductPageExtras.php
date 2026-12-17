<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Enums\LightTransmission;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Enums\WarrantyComponent;
use App\Models\Option;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use App\Services\Catalog\Colours\ProductColours;
use App\Services\Catalog\DefaultVariant;
use App\Services\Catalog\OfferedOptions;
use App\Services\Catalog\PrimaryCategory;
use App\Services\Catalog\ProductMaterial;
use App\Services\Legal\LegalPages;
use App\Services\Localization\SizeFormatter;
use App\Services\Media\MediaForLocale;
use App\Services\Media\ResponsiveImages;
use App\Services\Warranty\CategoryWarranty;
use App\Settings\AppearanceSettings;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What the product page shows besides the wizard: the gallery, the specification table and similar products (T-2.13.04).
 * Every value comes from the product's own data; nothing is typed into the page.
 */
final readonly class ProductPageExtras
{
    /** How many sibling products are looked at for each similar card wanted: some have no address or price in a language. */
    private const int CANDIDATES_PER_CARD = 4;

    public function __construct(private NewArrivals $cards, private MediaForLocale $localized, private SizeFormatter $sizes, private ResponsiveImages $images, private PrimaryCategory $primaryCategory, private DefaultVariant $defaultVariant, private ProductCardMedia $pictures, private LegalPages $legal, private ProductColours $colours, private ProductMaterial $materials) {}

    /**
     * @return list<array{url: string, thumb: string, alt: string, srcset: string, width: int, height: int}>
     */
    public function gallery(Product $product, string $name, string $locale): array
    {
        $images = [];

        foreach ($this->localized->ordered($product->getMedia(Product::GALLERY_COLLECTION), $locale) as $media) {
            $shown = $this->images->for($media);

            if (! $shown instanceof ResponsiveImage) {
                continue;
            }

            $images[] = ['url' => $shown->url, 'thumb' => $shown->thumb, 'alt' => $this->pictures->alt($product, $media, $name, $locale), 'srcset' => $shown->srcset, 'width' => $shown->width, 'height' => $shown->height];
        }

        // A product without a picture of its own shows the default one of the settings (ADR-0822).
        if ($images === [] && ($default = $this->pictures->placeholder($product, $name, $locale)) instanceof ResponsiveImage) {
            $images[] = ['url' => $default->url, 'thumb' => $default->thumb, 'alt' => $default->alt, 'srcset' => $default->srcset, 'width' => $default->width, 'height' => $default->height];
        }

        return $images;
    }

    /**
     * The stock code shown beside the title: the first active variant's, empty when the product has none.
     */
    public function sku(Product $product): ?string
    {
        $sku = $this->defaultVariant->of($product->id)?->sku_key;

        return is_string($sku) && $sku !== '' ? $sku : null;
    }

    /**
     * The product's own colours for the swatch line beside the title; none for a product without a colour of its own.
     *
     * @return list<array{name: string, hex: string}>
     */
    public function colourSwatches(Product $product, string $locale): array
    {
        $swatches = [];

        foreach ($this->colours->own($product->id) as $colour) {
            $name = trim((string) $colour->translated('name', $locale));

            if ($name !== '') {
                $swatches[] = ['name' => $name, 'hex' => $colour->colour_hex];
            }
        }

        return $swatches;
    }

    /**
     * Badges above the title as variant → label: made to measure, and new while the product is younger than the configured days.
     *
     * @return array<string, string>
     */
    public function badges(Product $product): array
    {
        $badges = [];

        if ($product->type->isWithdrawalExempt()) {
            $badges['made-to-measure'] = app(ProductBadgeTexts::class)->madeToMeasure();
        }

        if ($product->published_at !== null && $product->published_at->greaterThan(now()->subDays(app(AppearanceSettings::class)->new_badge_days))) {
            $badges['new'] = app(ProductBadgeTexts::class)->new();
        }

        return $badges;
    }

    /**
     * The size the starting price is for ("100 x 150 cm", SD-09); null for a product that is not made to measure.
     */
    public function defaultSize(Product $product): ?string
    {
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        return $width === null || $height === null ? null : $this->sizes->centimetreSize($width, $height, app()->getLocale());
    }

    /**
     * Label → value rows from the product's limits (centimetres) and lead time; rows without a value are left out.
     *
     * @return array<string, string>
     */
    public function specifications(Product $product): array
    {
        $rows = [];
        $locale = app()->getLocale();

        [$minWidth, $maxWidth, $minHeight, $maxHeight] = array_map($product->measure(...), ['min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm']);

        if ($minWidth !== null && $maxWidth !== null) {
            $rows[(string) __('store.specs.width')] = $this->sizes->centimetreRange($minWidth, $maxWidth, app()->getLocale());
        }

        if ($minHeight !== null && $maxHeight !== null) {
            $rows[(string) __('store.specs.height')] = $this->sizes->centimetreRange($minHeight, $maxHeight, app()->getLocale());
        }

        $lead = app(ProductLeadTime::class);

        if ($lead->text($product) !== null) {
            $rows[(string) __('store.specs.lead')] = trans_choice('store.specs.days', (int) $product->production_lead_days, ['count' => $lead->text($product)]);
        }

        $colours = $this->colours->names($this->colours->offered($product->id), $locale);

        if ($colours !== []) {
            $rows[(string) __('colours.product.colour')] = implode(', ', $colours);
        }

        $material = $this->materials->for($product, $locale);

        if ($material !== null) {
            $rows[(string) __('colours.product.material')] = $material;
        }

        $warranty = $this->warranty($product);

        if ($warranty !== '') {
            $rows[(string) __('warranty_terms.label')] = $warranty;
        }

        return [...$rows, ...$this->optionRows($product), ...app(ProductLimitRows::class)->for($product, $locale)];
    }

    /**
     * The option groups a buyer chooses from, as label => value names; groups that only describe the product are left out.
     *
     * @return array<string, list<string>>
     */
    public function choices(Product $product): array
    {
        return $this->groupedValues($this->offeredOptions($product)->reject(static fn (Option $option): bool => (bool) $option->group?->is_feature_only), app()->getLocale());
    }

    /**
     * One row per option group the product offers (fabric, mechanism, profile colour…) and the light transmission of its fabrics
     * (brief-adaptation.md row 2); every label and value is the catalogue's own.
     *
     * @return array<string, string>
     */
    private function optionRows(Product $product): array
    {
        $locale = app()->getLocale();
        $options = $this->offeredOptions($product);
        $rows = array_map(static fn (array $values): string => implode(', ', $values), $this->groupedValues($options, $locale));

        $light = $options->pluck('light_transmission_key')->filter()->unique()
            ->map(static fn (mixed $key): string => (string) __('listing.light_labels.'.($key instanceof LightTransmission ? $key->value : $key), [], $locale))->implode(', ');

        if ($light !== '') {
            $rows[(string) __('listing.groups.light', [], $locale)] = $light;
        }

        return $rows;
    }

    /**
     * @return Collection<int, Option> the active options the product offers, in group and option order
     */
    private function offeredOptions(Product $product): Collection
    {
        return app(OfferedOptions::class)->of($product->id);
    }

    /**
     * @param  iterable<Option>  $options
     * @return array<string, list<string>> group name => option names; a group or option without a name in the language is left out
     */
    private function groupedValues(iterable $options, string $locale): array
    {
        $rows = [];

        foreach (collect($options)->groupBy('option_group_id') as $group) {
            $label = $group->first()?->group?->translated('name', $locale);
            $values = array_values($group->map(static fn (Option $option): string => (string) $option->translated('name', $locale))->filter()->all());

            if (is_string($label) && $label !== '' && $values !== []) {
                $rows[$label] = $values;
            }
        }

        return $rows;
    }

    /**
     * Made-to-measure goods are configured in the wizard; a standard product too when it has something to choose (an option
     * group or more than one variant, brief-adaptation.md row 3). Anything else gets the plain add-to-cart button.
     */
    public function sellsThroughWizard(Product $product): bool
    {
        if ($product->type !== ProductType::Standard) {
            return $product->type->requiresDimensions();
        }

        return DB::table('product_option_groups')->where('product_id', $product->id)->whereNotIn('option_group_id', DB::table('option_groups')->select('id')->where('is_feature_only', true))->exists()
            || DB::table('product_variants')->where('product_id', $product->id)->where('status', VariantStatus::Active->value)->count() > 1;
    }

    /**
     * The published delivery and return texts of the language, for the product page's delivery tab.
     *
     * @return list<array{label: string, url: string}>
     */
    public function deliveryLinks(string $locale): array
    {
        $wanted = array_filter([config('legal.pages.delivery_policy.'.$locale), config('legal.pages.return_policy.'.$locale)], is_string(...));

        return array_values(array_filter($this->legal->links($locale), static fn (array $link): bool => array_any($wanted, static fn (string $slug): bool => str_ends_with(rtrim($link['url'], '/'), '/'.$slug))));
    }

    /**
     * The published warranty and after-sales text of the language, under the warranty tab's periods; null while it is not published.
     *
     * @return array{label: string, url: string}|null
     */
    public function warrantyLink(string $locale): ?array
    {
        return $this->legal->link('warranty_policy', $locale);
    }

    /**
     * The warranty periods the shop gives for this product, per part, from the active warranty terms of the product and of the
     * options it offers (the longest one when several apply); empty when none is recorded. The contract names this page as the
     * place where the period is stated.
     */
    public function warranty(Product $product): string
    {
        $parts = [];

        foreach ($this->warrantyTerms($product) as $term) {
            $parts[] = trans_choice('warranty_terms.months', $term['months'], ['part' => __('warranty_terms.components.'.$term['component']->value), 'count' => $term['months']]);
        }

        return implode(' · ', $parts);
    }

    /**
     * The same terms as data, in the order of the components: the facts under the pictures, the specifications tab and the structured
     * data all state these, so the request asks the database once.
     *
     * @return list<array{component: WarrantyComponent, months: int}>
     */
    public function warrantyTerms(Product $product): array
    {
        return app(RequestMemo::class)->remember('product-warranty-terms:'.$product->id, function () use ($product): array {
            $months = DB::table('warranty_policies')->where('is_active', true)
                ->where(static fn (Builder $query) => $query->where('product_id', $product->id)
                    ->orWhere(static fn (Builder $query) => $query->whereNull('product_id')->whereIn('option_id', DB::table('product_options')->select('option_id')->where('product_id', $product->id))))
                ->selectRaw('component_key, max(warranty_months) as months')->groupBy('component_key')->pluck('months', 'component_key');
            // A part with no term of its own or of an option takes the term of the product's categories (R-02).
            $months = $months->union(app(CategoryWarranty::class)->monthsFor($product->id));
            $terms = [];

            foreach (WarrantyComponent::cases() as $component) {
                if ($months->has($component->value)) {
                    $terms[] = ['component' => $component, 'months' => (int) $months->get($component->value)];
                }
            }

            return $terms;
        });
    }

    /**
     * Other published products from the same primary category, newest first.
     *
     * @return list<array{name: string, url: string, price: Money, compareAt: Money|null, image: ResponsiveImage|null, notifyUrl: string|null}>
     */
    public function similar(Product $product, string $locale): array
    {
        $picked = app(CuratedProducts::class)->of($product, CuratedProducts::RELATED);

        return $this->cards->forProducts($picked->isEmpty() ? $this->siblings($product) : $picked, $locale, $this->similarCount());
    }

    /**
     * Products the editor picked as going well with this one; none when nothing was picked.
     *
     * @return list<array{name: string, url: string, price: Money, compareAt: Money|null, image: ResponsiveImage|null, notifyUrl: string|null}>
     */
    public function complementary(Product $product, string $locale): array
    {
        return $this->cards->forProducts(app(CuratedProducts::class)->of($product, CuratedProducts::COMPLEMENTARY), $locale, $this->similarCount());
    }

    /**
     * Published products that share the product's primary category, newest first, never the product itself.
     *
     * @return Collection<int, Product>
     */
    public function siblings(Product $product): Collection
    {
        $categoryId = $this->primaryCategory->idOf($product);

        if ($categoryId === null) {
            return new Collection;
        }

        $ids = DB::table('category_product')->where('category_id', $categoryId)->where('is_primary', true)->where('product_id', '!=', $product->id)->pluck('product_id')->all();

        if ($ids === []) {
            return new Collection;
        }

        return Product::query()->whereIn('id', $ids)->where('status', PublicationStatus::Published)->newestFirst()->limit($this->similarCount() * self::CANDIDATES_PER_CARD)->get();
    }

    private function similarCount(): int
    {
        return max(1, app(AppearanceSettings::class)->similar_products_count);
    }
}
