<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;

/**
 * The systems hub and the system pages that belong to it (spec 078). The hub lists the system pages that are published and
 * ready in the language shown, in the order they were created; each system page names the hub as its parent. Both
 * read the same rows, so a title or summary changed on a system page changes its card and its structured data at once.
 *
 * @phpstan-type Card array{title: string, summary: string|null, url: string, path: string}
 */
final readonly class SystemPages
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * The system pages the hub shows in a language, one card each.
     *
     * @return list<Card>
     */
    public function cards(string $locale): array
    {
        $pages = Page::query()->where('kind', Page::KIND_SYSTEM)->where('status', PublicationStatus::Published)->with('translations')->orderBy('id')->get();
        $slugs = Slug::query()->where('locale', $locale)->whereIn('page_id', $pages->modelKeys())->pluck('slug', 'page_id');
        $cards = [];

        foreach ($pages as $page) {
            $translation = $page->translation($locale);
            $slug = $slugs->get($page->id);

            if ($translation instanceof PageTranslation && $translation->is_ready && is_string($slug)) {
                $cards[] = ['title' => $translation->title, 'summary' => $translation->summary, 'url' => $this->urls->absolute($slug, $locale), 'path' => $this->urls->path($slug, $locale)];
            }
        }

        return $cards;
    }

    /**
     * The hub as the parent step of a system page's breadcrumb, or null while the hub is not published in that language.
     *
     * @return array{name: string, url: string}|null
     */
    public function hubCrumb(string $locale): ?array
    {
        $hub = Page::query()->where('kind', Page::KIND_SYSTEM_HUB)->where('status', PublicationStatus::Published)->with('translations')->first();
        $translation = $hub?->translation($locale);
        $slug = $hub instanceof Page ? Slug::query()->where('locale', $locale)->where('page_id', $hub->id)->value('slug') : null;

        return $translation instanceof PageTranslation && $translation->is_ready && is_string($slug) ? ['name' => $translation->title, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }
}
