<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Mounting;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Collection;

/**
 * The mounting types as a short list of pages (spec 084): the hub shows one card per type, a mounting page leads to the
 * other mounting types and names the hub as its parent. Everything here reads the stored pages, so a title or summary changed on a
 * page changes its card, its structured data and its breadcrumb at once; a page that is not published and ready in the
 * language shown is never linked.
 *
 * @phpstan-type Link array{name: string, summary: string|null, url: string, path: string}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final class MountingPages
{
    /** @var array<string, Collection<int, Mounting>> the published mounting pages of one language, read once per request */
    private array $loaded = [];

    public function __construct(private ContentUrl $urls) {}

    /**
     * The mounting row of a mounting page; null for the hub and for any other page.
     */
    public function mountingOf(Page $page): ?Mounting
    {
        return $page->kind === Page::KIND_MOUNTING ? Mounting::query()->where('page_id', $page->id)->first() : null;
    }

    /**
     * The hub's cards, in the order set on the Mountings screen.
     *
     * @return list<Link>
     */
    public function cards(string $locale): array
    {
        return $this->links($this->published($locale), $locale);
    }

    /**
     * The other mounting types, as the places a visitor goes on to.
     *
     * @return list<Link>
     */
    public function others(Mounting $mounting, string $locale): array
    {
        return $this->links($this->published($locale)->filter(static fn (Mounting $other): bool => $other->page_id !== $mounting->page_id), $locale);
    }

    /**
     * The hub as the parent step of a mounting page's breadcrumb, or null while it is not published and ready in the language.
     *
     * @return Crumb|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = $this->hub($locale);

        return $hub === null ? null : ['name' => $hub['name'], 'url' => $hub['url']];
    }

    /**
     * The hub as a link with its summary (the home page's mounting card), or null while it is not published and ready in the language.
     *
     * @return Link|null
     */
    public function hub(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_MOUNTING_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        if (! $translation instanceof PageTranslation || ! $translation->is_ready || ! is_string($slug)) {
            return null;
        }

        $summary = is_string($translation->summary) && trim($translation->summary) !== '' ? trim($translation->summary) : null;

        return ['name' => $translation->title, 'summary' => $summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
    }

    /**
     * Every published mounting page that is ready in the language, in the order on the screen.
     *
     * @return Collection<int, Mounting>
     */
    private function published(string $locale): Collection
    {
        return $this->loaded[$locale] ??= Mounting::query()
            ->whereHas('page', static fn ($pages) => $pages->where('kind', Page::KIND_MOUNTING)->where('status', PublicationStatus::Published))
            ->with(['page.translations' => static fn ($translations) => $translations->select(['id', 'page_id', 'locale', 'title', 'summary', 'is_ready'])])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (Mounting $mounting): bool => $mounting->page?->translation($locale)?->is_ready === true)
            ->values();
    }

    /**
     * @param  Collection<int, Mounting>  $mountings
     * @return list<Link>
     */
    private function links(Collection $mountings, string $locale): array
    {
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $mountings->pluck('page_id'))->pluck('slug', 'page_id');
        $links = [];

        foreach ($mountings as $mounting) {
            $translation = $mounting->page?->translation($locale);
            $slug = $slugs->get($mounting->page_id);

            if ($translation instanceof PageTranslation && is_string($slug)) {
                $links[] = ['name' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $links;
    }
}
