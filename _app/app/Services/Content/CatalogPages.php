<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\CatalogPage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Media\DefaultPictures;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The catalog types as a short list of pages (spec 085): the hub shows one card per type, a catalog page leads to the
 * other catalog types and names the hub as its parent. Everything here reads the stored pages, so a title or summary changed on a
 * page changes its card, its structured data and its breadcrumb at once; a page that is not published and ready in the
 * language shown is never linked.
 *
 * @phpstan-type Link array{name: string, summary: string|null, url: string, path: string, image: ResponsiveImage|null}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class CatalogPages
{
    /** @var array<string, Collection<int, CatalogPage>> the published catalog pages of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls, private ResponsiveImages $images, private DefaultPictures $defaults) {}

    /**
     * The catalog row of a catalog page; null for the hub and for any other page.
     */
    public function catalogOf(Page $page): ?CatalogPage
    {
        return $page->kind === Page::KIND_CATALOG ? CatalogPage::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The hub's cards, in the order set on the CatalogPages screen.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        return $this->links($this->published($locale), $locale);
    }

    /**
     * The other catalog types, as the places a visitor goes on to.
     *
     * @return list<Link>
     */
    public function others(CatalogPage $catalog, string $locale): array
    {
        return $this->links($this->published($locale)->filter(static fn (CatalogPage $other): bool => $other->page_id !== $catalog->page_id), $locale);
    }

    /**
     * The hub as the parent step of a catalog page's breadcrumb, or null while it is not published and ready in the language.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_CATALOG_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * The published products of the category a catalogue page presents, in the catalogue order, capped by `listing.catalog_page_products`.
     *
     * @return list<int>
     */
    public function productIds(CatalogPage $catalog): array
    {
        if ($catalog->category_id === null) {
            return [];
        }

        return array_values(array_map('intval', DB::table('products')
            ->join('category_product', 'category_product.product_id', '=', 'products.id')
            ->where('category_product.category_id', $catalog->category_id)
            ->where('products.status', PublicationStatus::Published->value)
            ->orderBy('products.catalog_sort_key')->orderBy('products.id')
            ->limit((int) config('listing.catalog_page_products'))
            ->pluck('products.id')->all()));
    }

    /**
     * The address of the whole category in the language, or null when the page has no category or the category has no address there.
     *
     * @return array{url: string, name: string, label: string}|null
     */
    public function categoryLink(CatalogPage $catalog, string $locale): ?array
    {
        if ($catalog->category_id === null) {
            return null;
        }

        $slug = Slug::query()->where('locale', $locale)->where('category_id', $catalog->category_id)->value('slug');
        $name = DB::table('category_translations')->where('category_id', $catalog->category_id)->where('locale', $locale)->value('name');

        return is_string($slug) && is_string($name) ? ['url' => $this->urls->path($slug, $locale), 'name' => $name, 'label' => (string) __('store.catalogs.all_products', ['category' => $name], $locale)] : null;
    }

    /**
     * Every published catalog page that is ready in the language, in the order on the screen.
     *
     * @return Collection<int, CatalogPage>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= CatalogPage::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_CATALOG)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready']), 'category.media'])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (CatalogPage $catalog): bool => $catalog->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, CatalogPage>  $catalogs
     * @return list<Link>
     */
    private function links(Collection $catalogs, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $catalogs->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($catalogs as $catalog) {
            $translation = $catalog->page?->translation($locale);
            $slug = $slugs->get($catalog->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                // The picture of a catalogue is the cover of the category it presents, else the default category picture (spec 098 §6, ADR-0822).
                $cover = $catalog->category?->getFirstMedia('cover') ?? $this->defaults->category();
                $links[] = ['name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale), 'image' => $this->images->for($cover)];
            }
        }

        return $links;
    }
}
