<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Enums\ServiceOfferingKey;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\ServiceOffering;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;

/**
 * The shop's services as a short list of pages (spec 082): the hub shows one card per service, a service page leads to the
 * other services and names the hub as its parent. Everything here reads the stored pages, so a title or summary changed on a
 * page changes its card, its structured data and its breadcrumb at once; a page that is not published and ready in the
 * language shown is never linked.
 *
 * @phpstan-type Link array{name: string, summary: string|null, url: string, path: string}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class ServiceOfferingPages
{
    /** @var array<string, Collection<int, ServiceOffering>> the published service pages of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls) {}

    /**
     * The service row of a service page; null for the hub and for any other page.
     */
    public function offeringOf(Page $page): ?ServiceOffering
    {
        return $page->kind === Page::KIND_SERVICE_OFFERING ? ServiceOffering::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The hub's cards, in the order set on the Our Services screen.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        return $this->links($this->published($locale), $locale);
    }

    /**
     * The other services, as the places a visitor goes on to.
     *
     * @return list<Link>
     */
    public function others(ServiceOffering $offering, string $locale): array
    {
        return $this->links($this->published($locale)->filter(static fn (ServiceOffering $other): bool => $other->page_id !== $offering->page_id), $locale);
    }

    /**
     * The published page of one service in the language, or null while it is not published and ready there (the sample page leads
     * every "request a sample" button, ADR-0831).
     *
     * @return Link|null
     */
    public function linkOf(ServiceOfferingKey $key, string $locale): ?array
    {
        $offering = $this->published($locale)->first(static fn (ServiceOffering $offering): bool => $offering->offering_key === $key);

        return $offering instanceof ServiceOffering ? ($this->links(new Collection([$offering]), $locale)[0] ?? null) : null;
    }

    /**
     * The hub as the parent step of a service page's breadcrumb, or null while it is not published and ready in the language.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_SERVICE_OFFERING_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * Every published service page that is ready in the language, in the order on the screen.
     *
     * @return Collection<int, ServiceOffering>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= ServiceOffering::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_SERVICE_OFFERING)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready'])])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (ServiceOffering $offering): bool => $offering->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, ServiceOffering>  $offerings
     * @return list<Link>
     */
    private function links(Collection $offerings, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $offerings->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($offerings as $offering) {
            $translation = $offering->page?->translation($locale);
            $slug = $slugs->get($offering->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = ['name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $links;
    }
}
