<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\ServiceRegion;
use App\Models\Slug;
use App\Services\Regions\ProvinceNeighbours;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;

/**
 * The service regions as a tree of pages (spec 080, spec 111): the hub leads to the country page and to every province, a province to
 * its districts and areas and to the provinces it borders. Everything here reads the stored pages, so a title changed on a region page changes
 * its link everywhere, its breadcrumb and its structured data at once; pages that are not published and ready are never linked.
 *
 * @phpstan-type Link array{name: string, title: string, summary: string|null, url: string, path: string}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class ServiceRegionPages
{
    /** @var array<string, Collection<int, ServiceRegion>> the published regions of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls, private ServiceRegionCoverage $coverage, private ProvinceNeighbours $neighbours) {}

    /**
     * The region row of a region page, with the reference rows coverage needs; null for any other page.
     */
    public function regionOf(Page $page): ?ServiceRegion
    {
        return $page->kind === Page::KIND_SERVICE_REGION ? ServiceRegion::query()->where('page_id', $page->id)->with(['province', 'district'])->first() : null;
    }

    /**
     * The hub: the country page and the provinces our own teams visit as the places a visitor starts from, then every province and every
     * district and area under its province, so each region page is one click from the hub.
     *
     * @return array{roots: list<Link>, visited: list<Link>, provinces: list<Link>, districts: list<array{province: string, places: list<Link>}>}
     */
    public function hub(string $locale): array
    {
        $regions = $this->published($locale);
        $roots = $regions->filter(static fn (ServiceRegion $region): bool => $region->level === ServiceRegion::LEVEL_COUNTRY);
        $visited = $regions->filter(fn (ServiceRegion $region): bool => $region->level === ServiceRegion::LEVEL_PROVINCE && $this->coverage->visits($region));

        $provinces = $regions->filter(static fn (ServiceRegion $region): bool => $region->level === ServiceRegion::LEVEL_PROVINCE);
        $below = $regions->filter(static fn (ServiceRegion $region): bool => in_array($region->level, [ServiceRegion::LEVEL_AREA, ServiceRegion::LEVEL_DISTRICT], true))
            ->groupBy(static fn (ServiceRegion $region): string => (string) $region->province?->name);

        return [
            'roots' => $this->links($roots, $locale), 'visited' => $this->links($visited, $locale), 'provinces' => $this->links($provinces, $locale),
            'districts' => array_values($below->map(fn (Collection $places, string $province): array => ['province' => $province, 'places' => $this->links($places, $locale)])->all()),
        ];
    }

    /**
     * The places a region page leads to: its children, for a district the other districts of the same parent, for a province the
     * provinces it shares a land border with.
     *
     * @return array{children: list<Link>, neighbours: list<Link>, siblings: list<Link>, parent: Link|null}
     */
    public function around(ServiceRegion $region, string $locale): array
    {
        $regions = $this->published($locale);
        $children = $regions->filter(static fn (ServiceRegion $other): bool => $other->parent_page_id === $region->page_id);
        $siblings = $region->level === ServiceRegion::LEVEL_DISTRICT
            ? $regions->filter(static fn (ServiceRegion $other): bool => $other->parent_page_id === $region->parent_page_id && $other->page_id !== $region->page_id)
            : collect();
        $borders = $region->level === ServiceRegion::LEVEL_PROVINCE && $region->province_id !== null ? $this->neighbours->of($region->province_id) : [];
        $neighbours = $borders === [] ? collect() : $regions->filter(static fn (ServiceRegion $other): bool => $other->level === ServiceRegion::LEVEL_PROVINCE && in_array($other->province_id, $borders, true));
        $parent = $regions->first(static fn (ServiceRegion $other): bool => $other->page_id === $region->parent_page_id);

        return [
            'children' => $this->links($children, $locale),
            'neighbours' => $this->links($neighbours, $locale),
            'siblings' => $this->links($siblings, $locale),
            'parent' => $parent instanceof ServiceRegion ? ($this->links(new Collection([$parent]), $locale)[0] ?? null) : null,
        ];
    }

    /**
     * The breadcrumb steps between the hub and a region, from the outermost place down to the region's parent.
     *
     * @return list<Crumb>
     */
    public function ancestors(ServiceRegion $region, string $locale): array
    {
        $regions = $this->published($locale)->keyBy('page_id');
        $steps = [];
        $parentId = $region->parent_page_id;

        while ($parentId !== null && $regions->has($parentId) && count($steps) < count(ServiceRegion::LEVELS)) {
            $parent = $regions->get($parentId);

            if (! $parent instanceof ServiceRegion) {
                break;
            }

            $link = $this->links(new Collection([$parent]), $locale)[0] ?? null;

            if ($link !== null) {
                array_unshift($steps, ['name' => $link['name'], 'url' => $link['url']]);
            }

            $parentId = $parent->parent_page_id;
        }

        return $steps;
    }

    /**
     * The hub as the first step of a region's breadcrumb, or null while it is not published and ready.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_SERVICE_REGION_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * The days an order takes to arrive, as one phrase: "2-4" or "3" when both ends are equal.
     */
    public function days(ServiceRegion $region): string
    {
        return $region->delivery_min_days === $region->delivery_max_days ? (string) $region->delivery_min_days : $region->delivery_min_days.'-'.$region->delivery_max_days;
    }

    /**
     * Every published region page that is ready in the language, in tree order, with what coverage needs loaded.
     *
     * @return Collection<int, ServiceRegion>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= ServiceRegion::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_SERVICE_REGION)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready']), 'province', 'district'])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (ServiceRegion $region): bool => $region->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, ServiceRegion>  $regions
     * @return list<Link>
     */
    private function links(Collection $regions, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $regions->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($regions as $region) {
            $translation = $region->page?->translation($locale);
            $slug = $slugs->get($region->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = ['name' => $region->place_name, 'title' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $links;
    }
}
