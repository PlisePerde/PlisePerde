<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Data\Merchant\FeedDefinition;
use App\Data\Merchant\FeedResult;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\ShownPrice;
use App\Enums\PublicationStatus;
use App\Exceptions\Regions\FxRateUnavailableException;
use App\Models\Category;
use App\Models\FxRate;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Slug;
use App\Models\Zone;
use App\Services\Catalog\Colours\ColourSeriesFamilies;
use App\Services\Catalog\Colours\ProductColours;
use App\Services\Content\RichText;
use App\Services\Localization\TurkishText;
use App\Services\Media\DefaultPictures;
use App\Services\Media\MediaForLocale;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CountryZones;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Shipping\ProductShipping;
use App\Services\Store\ProductLeadTime;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Builds the rows of one country feed from the same services the product page and the JSON-LD use (GMC-01): the starting
 * price of the variant and the same stock answer. A product that cannot be bought on the site is left out with one reason (GMC-02).
 */
final readonly class MerchantFeedBuilder
{
    public const string REASON_NOT_PUBLISHED = 'not_published';

    public const string REASON_NO_TRANSLATION = 'no_translation';

    public const string REASON_NOT_INDEXABLE = 'locale_not_indexable';

    public const string REASON_NO_SLUG = 'no_slug';

    public const string REASON_NO_IMAGE = 'no_image';

    public const string REASON_NO_VARIANT = 'no_variant';

    public const string REASON_NOINDEX = 'noindex';

    public const string WARNING_NO_DESCRIPTION = 'no_description';

    public const string WARNING_NO_BRAND = 'no_brand';

    public const string WARNING_NO_GOOGLE_CATEGORY = 'no_google_category';

    public const string WARNING_SMALL_IMAGE = 'small_image';

    public const string WARNING_PROMOTIONAL_TEXT = 'promotional_text';

    private const int CHUNK = 200;

    private const int MAX_CATEGORY_DEPTH = 10;

    public const string REASON_NO_PRICE = 'no_price';

    public const string REASON_FREE = 'free';

    public function __construct(
        private StartingPrice $prices,
        private ProductAvailability $availability,
        private ShownPriceResolver $shownPrices,
        private CountryZones $zones,
        private FeedPriceConverter $converter,
        private GoogleCategories $googleCategories,
        private MerchantCustomLabels $customLabels,
        private ProductShipping $productShipping,
        private ProductColours $colours,
        private ColourSeriesFamilies $families,
        private SeoSettings $seo,
        private GeneralSettings $general,
        private ContentUrl $urls,
        private TurkishText $text,
        private BaseCurrency $currencies,
        private MediaForLocale $localized,
        private SeoMetaResolver $indexing,
        private DefaultPictures $defaults,
    ) {}

    /**
     * @throws FxRateUnavailableException when the feed's currency has no usable exchange rate
     */
    public function build(FeedDefinition $feed): FeedResult
    {
        $rows = [];
        $excluded = [];
        $warnings = [];
        $zone = $this->zones->byCodeKey($feed->zoneKey);
        $rate = $this->converter->rateFor($feed->currency);

        Product::query()->with('translations')->chunkById(self::CHUNK, function ($products) use ($feed, $zone, $rate, &$rows, &$excluded, &$warnings): void {
            $lookups = $this->lookupsFor($products, $feed->locale);
            $this->indexing->flush();
            $this->indexing->prime($products);

            foreach ($products as $product) {
                $label = $product->public_id;

                if ($product->status !== PublicationStatus::Published) {
                    $excluded[] = ['product' => $label, 'reason' => self::REASON_NOT_PUBLISHED, 'id' => $product->public_id];

                    continue;
                }

                $productRows = $this->rowsFor($product, $feed, $zone, $rate, $lookups, $reason);

                if ($productRows === null) {
                    $excluded[] = ['product' => (string) ($product->translated('name', $feed->locale) ?? $label), 'reason' => (string) $reason, 'id' => $product->public_id];

                    continue;
                }

                array_push($rows, ...$productRows);

                foreach ($this->warningsFor($product, $productRows, $feed) as $warning) {
                    $warnings[] = ['product' => (string) $product->translated('name', $feed->locale), 'reason' => $warning, 'id' => $product->public_id];
                }
            }
        });

        return new FeedResult($rows, $excluded, $warnings);
    }

    /**
     * What a listed product still lacks (§4): the checks read the rows that were just built, so report and file agree.
     *
     * @param  list<array<string, string>>  $rows
     * @return list<string>
     */
    private function warningsFor(Product $product, array $rows, FeedDefinition $feed): array
    {
        $first = $rows[0] ?? null;

        if ($first === null) {
            return [];
        }

        $warnings = [];
        $own = trim(RichText::plain((string) ($product->translated('description', $feed->locale) ?? $product->translated('short_description', $feed->locale))));

        if ($own === '') {
            $warnings[] = self::WARNING_NO_DESCRIPTION;
        }

        if (trim((string) $product->brand) === '') {
            $warnings[] = self::WARNING_NO_BRAND;
        }

        if ($first['google_product_category'] === '') {
            $warnings[] = self::WARNING_NO_GOOGLE_CATEGORY;
        }

        $main = $this->localized->pick($product->getMedia('gallery'), $feed->locale) ?? $this->defaults->product();
        $size = $main instanceof Media ? @getimagesize($main->getPath()) : null;

        if (is_array($size) && min($size[0], $size[1]) < config()->integer('merchant.image_min_side')) {
            $warnings[] = self::WARNING_SMALL_IMAGE;
        }

        $text = app(TurkishText::class)->lower($first['title'].' '.$first['description'], $feed->locale);
        /** @var list<string> $phrases */
        $phrases = config('merchant.promotional_phrases.'.$feed->locale, []);

        if (array_any($phrases, static fn (string $phrase): bool => str_contains($text, $phrase))) {
            $warnings[] = self::WARNING_PROMOTIONAL_TEXT;
        }

        return $warnings;
    }

    /**
     * @param  array{slugs: array<int, string>, categories: array<int, Category>, fabrics: array<int, Option>, variants: array<int, Collection<int, ProductVariant>>, colours: array<int, string>, series: array<int, int>}  $lookups
     * @return list<array<string, string>>|null null when the product is left out; $reason then says why
     */
    private function rowsFor(Product $product, FeedDefinition $feed, ?Zone $zone, ?FxRate $rate, array $lookups, ?string &$reason): ?array
    {
        $locale = $feed->locale;
        $reason = null;

        if (! in_array($locale, $this->seo->indexable_locales, true)) {
            $reason = self::REASON_NOT_INDEXABLE;

            return null;
        }

        // The editor's `noindex` of this language keeps the product out of every surface that offers it (GMC-02, SEO-23).
        if (! $this->indexing->allowsIndexing(SeoTarget::of($product), $locale)) {
            $reason = self::REASON_NOINDEX;

            return null;
        }

        $name = $product->translated('name', $locale);

        if (! is_string($name) || $name === '' || ! $product->isPublishedIn($locale)) {
            $reason = self::REASON_NO_TRANSLATION;

            return null;
        }

        $slug = $lookups['slugs'][$product->id] ?? null;

        if (! is_string($slug)) {
            $reason = self::REASON_NO_SLUG;

            return null;
        }

        $media = $this->localized->ordered($product->getMedia('gallery'), $locale);
        $default = $this->defaults->product();

        // A product without a picture of its own is listed with the default picture its page shows (ADR-0822).
        if ($media->isEmpty() && $default instanceof Media) {
            $media = collect([$default]);
        }

        if ($media->isEmpty()) {
            $reason = self::REASON_NO_IMAGE;

            return null;
        }

        $variants = $lookups['variants'][$product->id] ?? new Collection;

        if ($variants->isEmpty()) {
            $reason = self::REASON_NO_VARIANT;

            return null;
        }

        $rows = [];
        $limit = max(0, config()->integer('merchant.additional_images_max'));
        // A product made to the buyer's size says so, with the withdrawal exception, as the page does (§2).
        $notice = $product->type->isWithdrawalExempt() ? (string) __('merchant.made_to_measure', [], $locale) : '';
        $room = config()->integer('merchant.description_max_length') - ($notice === '' ? 0 : mb_strlen($notice) + 1);
        $description = $this->plain((string) ($product->translated('description', $locale) ?? $product->translated('short_description', $locale) ?? ''), $locale, $room);

        $primary = $lookups['categories'][$product->id] ?? null;
        $categoryName = $this->categoryName($primary, $locale);
        $productType = $this->categoryPath($primary, $locale);
        $googleCategory = $this->googleCategories->idFor($primary);
        $series = $lookups['series'][$product->id] ?? null;
        $family = $series === null ? null : $this->families->inSeries($series, $product->id, $locale);
        $ownMaterial = trim((string) $product->translated('material', $locale));
        $brand = trim((string) $product->brand) !== '' ? trim((string) $product->brand) : $this->general->brand_name;

        foreach ($variants as $variant) {
            $breakdown = $this->prices->forVariant($product, $variant);

            if (! $breakdown instanceof PriceBreakdown) {
                $reason = self::REASON_NO_PRICE;

                return null;
            }

            $shown = $this->shownPrices->forBreakdown($product, $breakdown, $zone);

            // Google lists nothing at no cost: a free item (the fabric sample while it is free) never becomes a row (G3 audit).
            if ($shown->priceMinor <= 0) {
                $reason = self::REASON_FREE;

                return null;
            }
            // The shown price is already in the zone's currency (the figure of the page and the JSON-LD); only a feed whose
            // currency is not its zone's is converted here.
            $inFeedCurrency = fn (int $shownMinor): int => $zone?->currency_code === $feed->currency ? $shownMinor : $this->converter->convert($shownMinor, $feed->currency, $rate);
            // A currency whose checkout is closed lists nothing as buyable.
            $inStock = ! $this->converter->isExpired($feed->currency) && $this->availability->isInStock($product, $variant);
            $fabric = $this->fabricName($variant, $lookups['fabrics'], $locale);
            $title = $this->plain($variants->count() > 1 && $fabric !== null ? $name.' — '.$fabric : $name, $locale, config()->integer('merchant.title_max_length'));

            $rows[] = [
                'id' => $variant->sku_key,
                'item_group_id' => $family->publicId ?? ($variants->count() > 1 ? $product->public_id : ''),
                'title' => $title,
                'description' => trim(($description === '' ? $title : $description).' '.$notice),
                'link' => $this->variantLink($this->urls->absolute($slug, $locale), $variant, $variants->count(), $lookups['fabrics'], $locale),
                'image_link' => $this->imageUrl($media->first()),
                'additional_image_link' => $media->slice(1, $limit)->map(fn (mixed $item): string => $this->imageUrl($item))->implode(','),
                'price' => $this->money($inFeedCurrency($shown->compareAtMinor ?? $shown->priceMinor), $feed->currency),
                'sale_price' => $shown->compareAtMinor === null ? '' : $this->money($inFeedCurrency($shown->priceMinor), $feed->currency),
                'sale_price_effective_date' => $this->salePeriod($shown),
                'availability' => $inStock ? 'in_stock' : 'out_of_stock',
                'brand' => $brand,
                'condition' => 'new',
                'color' => $lookups['colours'][$variant->id] ?? '',
                'size' => $this->feedSize($product),
                'material' => $ownMaterial !== '' ? $ownMaterial : ($this->composition($variant, $lookups['fabrics'], $locale) ?? $fabric ?? ''),
                'gtin' => $variant->gtin ?? '',
                'mpn' => $variant->mpn ?? '',
                'identifier_exists' => (string) $variant->gtin === '' && (string) $variant->mpn === '' ? 'no' : '',
                'google_product_category' => $googleCategory,
                'product_type' => $productType,
                ...$this->customLabels->values(['category' => $categoryName, 'net_minor' => $breakdown->unitNetMinor, 'on_sale' => $shown->onSale, 'product_type' => $product->type->value, 'in_stock' => $inStock]),
                'shipping' => $this->shipping($product, $variant, $feed, $zone, $shown->netMinor),
                'min_handling_time' => (string) (app(ProductLeadTime::class)->of($product)['min'] ?? $product->production_lead_days),
                'max_handling_time' => (string) $product->production_lead_days,
                'return_policy_label' => $product->type->isWithdrawalExempt() ? config()->string('merchant.return_policy_labels.withdrawal_exempt') : '',
            ];
        }

        return $rows;
    }

    /**
     * The sale window Google requires next to every `sale_price` (GMC-05, ISO 8601 with offset): the promotion's own start and
     * end. A promotion without a start counts from today; one without an end is stated for `seo.price_valid_days`, the same
     * horizon the JSON-LD gives, and renewed by every feed run. Empty without a `sale_price`.
     */
    private function salePeriod(ShownPrice $shown): string
    {
        if ($shown->compareAtMinor === null) {
            return '';
        }

        $timezone = $this->general->timezone;
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $start = $shown->startsAt === null ? $today : CarbonImmutable::parse($shown->startsAt, 'UTC')->setTimezone($timezone);
        $end = $shown->endsAt === null ? $today->addDays($this->seo->price_valid_days)->endOfDay() : CarbonImmutable::parse($shown->endsAt, 'UTC')->setTimezone($timezone);

        return $start->format('Y-m-d\TH:i:sP').'/'.$end->format('Y-m-d\TH:i:sP');
    }

    /**
     * The address that opens the page with this row's variant chosen, so the first HTML shows the row's price (§2). The wizard
     * address stays `noindex, follow` and keeps the clean canonical. A product with one variant needs no parameter.
     *
     * @param  array<int, Option>  $fabrics
     */
    private function variantLink(string $url, ProductVariant $variant, int $variants, array $fabrics, string $locale): string
    {
        $option = $variant->fabric_option_id === null ? null : ($fabrics[$variant->fabric_option_id] ?? null);
        $group = $option instanceof Option ? $option->group?->code_key : null;

        if ($variants < 2 || ! $option instanceof Option || $group === null) {
            return $url;
        }

        $names = config()->array('wizard.query')[$locale] ?? config()->array('wizard.query')['tr'];

        return $url.'?'.http_build_query([(string) $names['choices'] => [$group => $option->value_key]]);
    }

    /**
     * The primary category's path from the top, `Parent > Child` (§2).
     */
    private function categoryPath(?Category $category, string $locale): string
    {
        $names = [];

        for ($depth = 0; $category instanceof Category && $depth < self::MAX_CATEGORY_DEPTH; $depth++) {
            $name = $this->categoryName($category, $locale);

            if ($name !== '') {
                array_unshift($names, $name);
            }

            $category = $category->parent_id === null ? null : Category::query()->with('translations')->find($category->parent_id);
        }

        return implode(' > ', $names);
    }

    /**
     * The feed's `size` of a made-to-measure product in centimetres; empty for every other type.
     */
    private function feedSize(Product $product): string
    {
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        return $width === null || $height === null ? '' : ($width / 10).'x'.($height / 10).' cm';
    }

    private function money(int $minor, string $currency): string
    {
        $exponent = $this->currencies->exponentOf($currency);
        $unit = 10 ** $exponent;
        $fraction = $exponent === 0 ? '' : '.'.str_pad((string) ($minor % $unit), $exponent, '0', STR_PAD_LEFT);

        return intdiv($minor, $unit).$fraction.' '.$currency;
    }

    /**
     * The picture on the site's own address, as the `link` beside it (G3 audit): a disk with a relative address is joined to
     * `site_url` rather than to `APP_URL`, so a feed written by a worker with another host never mixes domains; a disk with an
     * absolute address (a CDN) keeps it.
     */
    private function imageUrl(mixed $media): string
    {
        $url = $media->getUrl();

        return str_starts_with($url, 'http') ? $url : rtrim($this->general->site_url, '/').'/'.ltrim($url, '/');
    }

    /**
     * The slug, primary category, active variants and fabric option of a whole chunk in a fixed number of queries (instead of
     * one set per product).
     *
     * @param  Collection<int, Product>  $products
     * @return array{slugs: array<int, string>, categories: array<int, Category>, fabrics: array<int, Option>, variants: array<int, Collection<int, ProductVariant>>, colours: array<int, string>, series: array<int, int>}
     */
    private function lookupsFor(Collection $products, string $locale): array
    {
        $ids = $products->pluck('id');
        $primaryIds = DB::table('category_product')->whereIn('product_id', $ids)->where('is_primary', 1)->pluck('category_id', 'product_id');
        $categories = Category::query()->with('translations')->whereKey($primaryIds->unique()->values())->get()->keyBy('id');
        $variants = ProductVariant::query()->whereIn('product_id', $ids)->where('status', 'active')->orderBy('sort_order')->orderBy('id')->get();
        $fabricIds = $variants->pluck('fabric_option_id')->filter()->unique()->values();

        return [
            'slugs' => Slug::query()->whereIn('product_id', $ids)->where('locale', $locale)->pluck('slug', 'product_id')->all(),
            'categories' => $primaryIds->map(static fn (mixed $categoryId): ?Category => $categories->get((int) $categoryId))->filter()->all(),
            'fabrics' => Option::query()->with(['translations', 'group'])->whereKey($fabricIds)->get()->keyBy('id')->all(),
            'variants' => $variants->groupBy('product_id')->all(),
            'colours' => $this->colours->variantLabels($variants, $locale),
            'series' => DB::table('colour_series_products')->whereIn('product_id', $ids)->pluck('colour_series_id', 'product_id')->map(intval(...))->all(),
        ];
    }

    /**
     * @param  array<int, Option>  $fabrics
     */
    private function composition(ProductVariant $variant, array $fabrics, string $locale): ?string
    {
        $option = $variant->fabric_option_id === null ? null : ($fabrics[$variant->fabric_option_id] ?? null);
        $composition = trim(RichText::plain((string) $option?->translated('composition', $locale)));

        return $composition === '' ? null : $composition;
    }

    /**
     * @param  array<int, Option>  $fabrics
     */
    private function fabricName(ProductVariant $variant, array $fabrics, string $locale): ?string
    {
        $option = $variant->fabric_option_id === null ? null : ($fabrics[$variant->fabric_option_id] ?? null);
        $name = $option instanceof Option ? $option->translations->firstWhere('locale', $locale)?->name : null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    private function categoryName(?Category $category, string $locale): string
    {
        $name = $category instanceof Category ? $category->translations->firstWhere('locale', $locale)?->name : null;

        return is_string($name) ? $name : '';
    }

    /**
     * The fee of one unit as the product page and the JSON-LD offer state it; empty when the shop's set-up does not say it,
     * so that the shipping settings of the Merchant Center account apply (merchant-center.md §2).
     */
    private function shipping(Product $product, ProductVariant $variant, FeedDefinition $feed, ?Zone $zone, int $unitNetMinor): string
    {
        $fee = $zone instanceof Zone && $zone->currency_code === $feed->currency ? $this->productShipping->unitFee($product, $unitNetMinor, $zone, $variant) : null;

        // Google reads an unnamed `shipping` value as country:region:service:price; the region stays empty for the whole country.
        return $fee === null ? '' : $feed->country.'::'.config()->string('merchant.shipping_service').':'.$this->money($fee, $feed->currency);
    }

    /**
     * Plain text without markup or shouting (GMC-15): tags removed, space collapsed, all-capital words written normally (abbreviations listed in `merchant.uppercase_words` stay as they are), length capped.
     */
    private function plain(string $value, string $locale, int $max): string
    {
        $value = trim((string) preg_replace('/\s+/u', ' ', RichText::plain($value)));
        $keep = config()->array('merchant.uppercase_words');
        $value = (string) preg_replace_callback('/\b[\p{Lu}]{3,}\b/u', fn (array $match): string => in_array($match[0], $keep, true) ? $match[0] : $this->text->title($match[0], $locale), $value);

        return mb_strlen($value) > $max ? rtrim(mb_substr($value, 0, $max - 1)).'…' : $value;
    }
}
