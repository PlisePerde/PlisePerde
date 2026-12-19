<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\CatalogPage;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Media\DefaultPictures;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The catalog types as a short list of pages (spec 085): the hub shows one card per type, a catalog page leads to the
 * other catalog types and names the hub as its parent. Everything here reads the stored pages, so a title or summary changed on a
 * page changes its card, its structured data and its breadcrumb at once; a page that is not published and ready in the
 * language shown is never linked.
 *
 * @phpstan-type Link array{id: int, name: string, summary: string|null, url: string, path: string, image: ResponsiveImage|null}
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
     * The picture of a catalogue: the one chosen on its page, else the cover of its first series, else the default category picture (ADR-0822).
     */
    public function cover(CatalogPage $catalog): ?Media
    {
        $catalog->loadMissing(['page.coverMedia', 'series.category.translations', 'series.category.media']);

        return $catalog->page->coverMedia ?? $catalog->series->first()?->category?->getFirstMedia(Category::COVER_COLLECTION) ?? $this->defaults->category();
    }

    /**
     * Every published catalog page that is ready in the language, in the order on the screen.
     *
     * @return Collection<int, CatalogPage>
     */
    public function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= CatalogPage::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_CATALOG)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready', 'updated_at']), 'page.coverMedia', 'series.translations', 'series.category.translations', 'series.category.media'])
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
                $links[] = ['id' => $catalog->id, 'name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale), 'image' => $this->images->for($this->cover($catalog))];
            }
        }

        return $links;
    }
}
