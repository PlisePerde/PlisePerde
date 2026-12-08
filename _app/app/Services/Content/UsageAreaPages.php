<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Enums\UsageAreaGroup;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Models\UsageArea;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;

/**
 * The usage areas as a catalogue (spec 081): the hub lists the pages of every space under its group, a usage area page leads to
 * the other pages of its group and names the hub as its parent. Everything here reads the stored pages, so a title or summary
 * changed on a page changes its card, its structured data and its breadcrumb at once; a page that is not published and ready in
 * the language shown is never linked.
 *
 * @phpstan-type Link array{name: string, summary: string|null, url: string, path: string}
 * @phpstan-type Group array{key: string, name: string, introduction: string, links: list<Link>}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class UsageAreaPages
{
    /** @var array<string, Collection<int, UsageArea>> the published usage areas of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls) {}

    /**
     * The usage area row of a usage area page; null for the hub and for any other page.
     */
    public function areaOf(Page $page): ?UsageArea
    {
        return $page->kind === Page::KIND_USAGE_AREA ? UsageArea::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The hub's catalogue: the groups in their fixed order, each with its pages in the order set on the Usage Areas screen.
     * A group with no page to show is left out.
     *
     * @return list<Group>
     */
    public function catalogue(string $locale): array
    {
        $areas = $this->published($locale);
        $groups = [];

        foreach (UsageAreaGroup::cases() as $group) {
            $links = $this->links($areas->filter(static fn (UsageArea $area): bool => $area->group_key === $group), $locale);

            if ($links !== []) {
                $groups[] = ['key' => $group->value, 'name' => $group->getLabel(), 'introduction' => $group->introduction(), 'links' => $links];
            }
        }

        return $groups;
    }

    /**
     * Every page the hub lists, flat and in catalogue order, for the structured data.
     *
     * @return list<Link>
     */
    public function flat(string $locale): array
    {
        return array_merge(...array_map(static fn (array $group): array => $group['links'], $this->catalogue($locale)));
    }

    /**
     * The other pages of the same group, as the places a visitor goes on to.
     *
     * @return list<Link>
     */
    public function sameGroup(UsageArea $area, string $locale): array
    {
        return $this->links($this->published($locale)->filter(static fn (UsageArea $other): bool => $other->group_key === $area->group_key && $other->page_id !== $area->page_id), $locale);
    }

    /**
     * The hub as the parent step of a usage area's breadcrumb, or null while it is not published and ready in the language.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_USAGE_AREA_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * Every published usage area page that is ready in the language, by group order, then the order on the screen.
     *
     * @return Collection<int, UsageArea>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= UsageArea::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_USAGE_AREA)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready'])])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (UsageArea $area): bool => $area->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, UsageArea>  $areas
     * @return list<Link>
     */
    private function links(Collection $areas, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $areas->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($areas as $area) {
            $translation = $area->page?->translation($locale);
            $slug = $slugs->get($area->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = ['name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $links;
    }
}
