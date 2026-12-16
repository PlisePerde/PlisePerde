<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Models\Colour;
use App\Models\ColourTranslation;
use App\Models\InfoPage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\Search\SearchProductCards;
use App\Services\Store\ListingCards;
use Illuminate\Support\Facades\DB;

/**
 * What an information page shows besides its text (spec 087): the lists come from the shop's own data, so a page never states a
 * colour, a model, a variety or a price by hand. Prices, colours and models read the published products and the active colours;
 * varieties lead to the catalogue pages; the calculator and the reviews are components drawn by the view.
 *
 * @phpstan-type Section array{products: list<array<string, mixed>>, varieties: list<array{name: string, summary: string|null, url: string, path: string}>, colours: list<array{name: string, hex: string}>, calculator: bool, reviews: bool, key: string}
 */
final readonly class InfoPages
{
    public function __construct(private SearchProductCards $products, private ListingCards $cards, private CatalogPages $catalogs, private ContentBlockData $blocks) {}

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
        $listsProducts = in_array($key, [InfoPageKey::Models, InfoPageKey::Prices], true);

        return [
            'key' => $key->value,
            'products' => $listsProducts ? $this->catalogueCards($locale, config()->integer('listing.catalog_page_products')) : [],
            'varieties' => $key === InfoPageKey::Varieties ? $this->catalogs->cards($locale) : [],
            'colours' => $key === InfoPageKey::Colours ? $this->colours($locale) : [],
            'calculator' => $key === InfoPageKey::PriceCalculator,
            'reviews' => $key === InfoPageKey::Reviews,
        ];
    }

    /**
     * The published products in catalogue order as listing cards. The models and prices pages show the first page of them
     * (listing.catalog_page_products); a service region page passes no limit and shows every one.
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

    /**
     * The active colours in their order, with the name in the language shown (a colour without a name there is left out).
     *
     * @return list<array{name: string, hex: string}>
     */
    private function colours(string $locale): array
    {
        $names = ColourTranslation::query()->where('locale', $locale)->pluck('name', 'colour_id');
        $colours = [];

        foreach (Colour::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() as $colour) {
            $name = $names->get($colour->id);

            if (is_string($name) && $name !== '') {
                $colours[] = ['name' => $name, 'hex' => $colour->colour_hex];
            }
        }

        return $colours;
    }
}
