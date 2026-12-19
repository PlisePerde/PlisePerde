<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Models\InfoPage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Pricing\CalculatorCatalog;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\PriceGrid;
use App\Services\Pricing\PriceListPage;
use App\Services\Pricing\PriceReceipt;
use App\Services\Reviews\ReviewLedger;
use App\Services\Routing\ContentUrl;
use App\Services\Search\SearchProductCards;
use App\Services\Store\ListingCards;
use App\Services\Video\VideoHall;
use Illuminate\Support\Facades\DB;

/**
 * What an information page shows besides its text (spec 087): the lists come from the shop's own data, so a page never states a
 * colour, a model, a variety or a price by hand. Prices and models read the published products; the colours page draws its chart from the products' colours (ColourChart);
 * varieties map the system, mounting and usage pages (VarietyAtlas); the models page shows its model families (ModelShowcase); the calculator and the review ledger
 * are components drawn by the view; the ledger's first page is given here for the page's mirror (ReviewLedger).
 *
 * @phpstan-import-type View from PriceListPage as PriceList
 * @phpstan-import-type Showcase from ModelShowcase
 * @phpstan-import-type Receipt from PriceReceipt
 * @phpstan-import-type Grid from PriceGrid
 * @phpstan-import-type Example from CalculatorCatalog
 * @phpstan-import-type CalculatorProduct from CalculatorCatalog
 * @phpstan-import-type Sheet from FeatureSheet
 * @phpstan-import-type Atlas from VarietyAtlas as VarietyMap
 * @phpstan-import-type Chart from ColourChart
 * @phpstan-import-type Ledger from ReviewLedger
 * @phpstan-import-type Item from VideoHall as VideoItem
 *
 * @phpstan-type CalculatorExamples array{product: CalculatorProduct, model: string, rows: list<Example>, worked: Example|null, updated: string|null}
 * @phpstan-type Section array{products: list<array<string, mixed>>, colourChart: Chart|null, calculator: bool, reviews: bool, key: string, atlas: PriceList|null, showcase: Showcase|null, receipt: Receipt|null, grid: Grid|null, calculatorPath: string|null, examples: CalculatorExamples|null, features: Sheet|null, varietyAtlas: VarietyMap|null, ledger: Ledger|null, videos: list<VideoItem>|null}
 */
final readonly class InfoPages
{
    public function __construct(private SearchProductCards $products, private ListingCards $cards, private ContentBlockData $blocks, private ContentUrl $urls, private PriceListPage $priceList, private ModelShowcase $showcase, private PriceReceipt $receipt, private PriceGrid $grid, private CalculatorCatalog $calculator, private PriceAtlas $atlas, private FeatureSheet $features, private VarietyAtlas $varieties, private ColourChart $colourChart, private ReviewLedger $ledger, private VideoHall $videoHall) {}

    /**
     * The Customer Reviews page as the reviews route draws it: its words in the language shown; null while the page is not seeded, not
     * published or not ready in the language.
     *
     * @return array{page: Page, title: string, summary: string|null, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}|null
     */
    public function reviewsContent(string $locale): ?array
    {
        $page = InfoPage::query()->where('info_key', InfoPageKey::Reviews->value)->first()?->page;
        $translation = $page?->translation($locale);

        if (! $page instanceof Page || $page->status !== PublicationStatus::Published || ! $translation instanceof PageTranslation || ! $translation->is_ready) {
            return null;
        }

        $blocks = (array) ($translation->content_blocks['blocks'] ?? []);

        return ['page' => $page, 'title' => $translation->title, 'summary' => $translation->summary, 'blocks' => $this->blocks->fill($blocks, $locale), 'faq' => PageBlocks::faqItems(['blocks' => $blocks])];
    }

    public function keyOf(Page $page): ?InfoPageKey
    {
        return InfoPage::query()->where('page_id', $page->id)->first()?->info_key;
    }

    /**
     * @return Section
     */
    public function section(InfoPageKey $key, string $locale): array
    {
        // The models page is where a service region page sends the visitor for the whole range: it shows every made-to-measure
        // product on the shelf of its model family (spec 102). Only while no family has a priced line yet (a new shop) does it fall
        // back to the flat grid of the range, so the promise of the region pages still holds.
        $showcase = $key === InfoPageKey::Models ? $this->showcase->for($locale) : null;
        $showcase = $showcase !== null && $showcase['families'] !== [] ? $showcase : null;
        // The prices page shows no product grid (spec 103): its price list links every model, and the grid's pictures were most of
        // its weight.
        $products = $key === InfoPageKey::Models && $showcase === null ? $this->catalogueCards($locale) : [];
        $isPrices = $key === InfoPageKey::Prices;

        return [
            'key' => $key->value,
            'products' => $products,
            // The colours page is a colour chart: every fabric colour by tone, with the models that carry it (spec 107).
            'colourChart' => $key === InfoPageKey::Colours ? $this->colourChart->for($locale) : null,
            'calculator' => $key === InfoPageKey::PriceCalculator,
            'reviews' => $key === InfoPageKey::Reviews,
            'atlas' => $isPrices ? $this->priceList->for($locale) : null,
            'showcase' => $showcase,
            'receipt' => $isPrices ? $this->receipt->for($locale) : null,
            'grid' => $isPrices ? $this->grid->for($locale) : null,
            'calculatorPath' => $isPrices ? $this->path(InfoPageKey::PriceCalculator, $locale) : null,
            'examples' => $key === InfoPageKey::PriceCalculator ? $this->calculatorExamples($locale) : null,
            // The features page is a technical sheet of the blind, read from the published products (spec 105).
            'features' => $key === InfoPageKey::Features ? $this->features->for($locale) : null,
            // The varieties page maps the kinds of pleated blind on four axes, each variety a link to its own page (spec 106).
            'varietyAtlas' => $key === InfoPageKey::Varieties ? $this->varieties->for($locale, $this->modelsPath($locale)) : null,
            // The reviews page is a review ledger: the scale, the publication rules and every review newest first (spec 109).
            'ledger' => $key === InfoPageKey::Reviews ? $this->ledger->firstPage($locale) : null,
            // The video page is a hall: the featured video in the player and every published video as a cover in the list (spec 110).
            'videos' => $key === InfoPageKey::Videos ? $this->videoHall->for($locale) : null,
        ];
    }

    /**
     * The price calculator page's worked examples (spec 104): the windows of the setting priced with the calculator's first product,
     * the one the formula band works through (the first that rounds up and is billed by its area, else the first), and the date of
     * the last price change; null while the shop has no model to price with.
     *
     * @return CalculatorExamples|null
     */
    private function calculatorExamples(string $locale): ?array
    {
        $examples = $this->calculator->examples($locale);

        if ($examples['product'] === null || $examples['rows'] === []) {
            return null;
        }

        $worked = array_find($examples['rows'], static fn (array $row): bool => $row['window']['rounded'] && ! $row['window']['flat']) ?? $examples['rows'][0];

        return [
            'product' => $examples['product'],
            'model' => $this->calculator->models($locale)[0]['name'] ?? '',
            'rows' => $examples['rows'],
            'worked' => $worked,
            'updated' => $this->atlas->updatedAt()?->toIso8601String(),
        ];
    }

    /**
     * The address of the models page in a language, or null while it is not published and ready there: a service region page links
     * to it for the whole range.
     */
    public function modelsPath(string $locale): ?string
    {
        return $this->path(InfoPageKey::Models, $locale);
    }

    /**
     * The address of an information page in a language, or null while it is not published and ready there.
     */
    public function path(InfoPageKey $key, string $locale): ?string
    {
        $page = InfoPage::query()->where('info_key', $key->value)->first()?->page;
        $translation = $page?->translation($locale);

        if (! $page instanceof Page || $page->status !== PublicationStatus::Published || ! $translation instanceof PageTranslation || ! $translation->is_ready) {
            return null;
        }

        $slug = Slug::query()->where('locale', $locale)->where('page_id', $page->id)->value('slug');

        return is_string($slug) ? $this->urls->path($slug, $locale) : null;
    }

    /**
     * The published products in catalogue order as listing cards. The models page shows every one; the prices page the first page
     * of them (listing.catalog_page_products) and a service region page its own first page (listing.region_page_products).
     *
     * @return list<array<string, mixed>>
     */
    public function catalogueCards(string $locale, ?int $limit = null): array
    {
        return array_map(fn ($item): array => $this->cards->card($item, false), $this->products->for($this->productIds($limit), $locale));
    }

    /**
     * The published products in the catalogue order, at most `$limit` of them when one is given.
     *
     * @return list<int>
     */
    private function productIds(?int $limit): array
    {
        return array_values(array_map('intval', DB::table('products')
            ->where('status', PublicationStatus::Published->value)
            ->orderBy('catalog_sort_key')->orderBy('id')
            ->when($limit !== null, static fn ($query) => $query->limit((int) $limit))
            ->pluck('id')->all()));
    }
}
