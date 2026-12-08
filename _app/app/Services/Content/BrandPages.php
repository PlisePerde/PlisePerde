<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Brand;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The brands as pages (spec 083): the hub lists one card per brand, a brand page lists the brand's published products and leads to
 * the other brands, and a product leads to its brand's page. Everything reads the stored pages, so a title changed on a brand page
 * changes its card, its breadcrumb and its structured data at once; a page that is not published and ready in the language shown is
 * never linked.
 *
 * @phpstan-type Link array{name: string, title: string, summary: string|null, url: string, path: string}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class BrandPages
{
    /** @var array<string, Collection<int, Brand>> the published brand pages of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls) {}

    /**
     * The brand row of a brand page; null for any other page.
     */
    public function brandOf(Page $page): ?Brand
    {
        return $page->kind === Page::KIND_BRAND ? Brand::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The brand page an address names in a language, with its brand row; null when the slug belongs to no brand page.
     *
     * @return array{page: Page, brand: Brand}|null
     */
    public function pageFor(string $slug, string $locale): ?array
    {
        $pageId = Slug::query()->where('locale', $locale)->where('slug', $slug)->value('page_id');
        $page = $pageId === null ? null : Page::query()->where('kind', Page::KIND_BRAND)->find($pageId);
        $brand = $page instanceof Page ? Brand::query()->where('page_id', $page->id)->first() : null;

        return $page instanceof Page && $brand instanceof Brand ? ['page' => $page, 'brand' => $brand] : null;
    }

    /**
     * One card per brand, in the order set on the screen.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        return $this->links($this->published($locale), $locale);
    }

    /**
     * The other brands, for the links at the end of a brand page.
     *
     * @return list<Link>
     */
    public function others(Brand $brand, string $locale): array
    {
        return $this->links($this->published($locale)->reject(static fn (Brand $other): bool => $other->id === $brand->id), $locale);
    }

    /**
     * The page of the brand a product carries, or null while the brand has no page that is published and ready in the language.
     *
     * @return Link|null
     */
    public function linkFor(?string $name, string $locale): ?array
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        $brand = $this->published($locale)->first(static fn (Brand $candidate): bool => $candidate->name === $name);

        return $brand instanceof Brand ? ($this->links(new Collection([$brand]), $locale)[0] ?? null) : null;
    }

    /**
     * The ids of the published products that carry the brand, in the catalogue order.
     *
     * @return list<int>
     */
    public function productIds(Brand $brand): array
    {
        return array_values(array_map('intval', DB::table('products')->where('brand', $brand->name)->where('status', PublicationStatus::Published->value)->orderBy('catalog_sort_key')->orderBy('id')->pluck('id')->all()));
    }

    /**
     * The hub as the first step of a brand page's breadcrumb, or null while it is not published and ready.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_BRAND_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * @return Collection<int, Brand>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= Brand::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_BRAND)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready'])])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (Brand $brand): bool => $brand->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, Brand>  $brands
     * @return list<Link>
     */
    private function links(Collection $brands, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $brands->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($brands as $brand) {
            $translation = $brand->page?->translation($locale);
            $slug = $slugs->get($brand->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = [
                    'name' => $brand->name, 'title' => $translation->title, 'summary' => $translation->summary,
                    'url' => $this->urls->brandAbsolute($slug, $locale), 'path' => $this->urls->brandPath($slug, $locale),
                ];
            }
        }

        return $links;
    }
}
