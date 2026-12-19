<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;

/**
 * The category block of the home page (the model row): the cards it shows, the sentence beside its heading and the page its height
 * line leads to. One resolver for the page, its JSON-LD and its Markdown mirror, so the three always say the same thing. Without a
 * heading of its own the row takes the title of the page it leads to (in the language shown), so the heading names the product and
 * never the brand.
 *
 * @phpstan-type RailLink array{url: string, label: string, title: string|null}
 * @phpstan-type Rail array{items: list<array<string, mixed>>, intro: string, all: RailLink|null, title: string|null}
 */
final readonly class HomeModelRail
{
    private const int CATEGORY_LIMIT = 8;

    public function __construct(private StoreMenu $menu, private CategoryDescriptions $descriptions, private ContentUrl $urls, private ContentAlternates $alternates) {}

    /**
     * @param  array<string, mixed>  $block  the stored block (HomeBlocks::categories)
     * @return Rail|null null when no card is left to show
     */
    public function resolve(array $block, string $locale): ?array
    {
        $items = $this->descriptions->attach($this->shown($block), $locale);

        if ($items === []) {
            return null;
        }

        $intro = isset($block['intro']) && is_string($block['intro']) && trim($block['intro']) !== '' ? trim($block['intro']) : (string) __('store.home.models_intro', [], $locale);

        $all = $this->link($block, $locale);

        return ['items' => $items, 'intro' => $intro, 'all' => $all, 'title' => $all['title'] ?? null];
    }

    /**
     * The cards of the block, without the categories its editor hid from the home page.
     *
     * @param  array<string, mixed>  $block
     * @return list<array<string, mixed>>
     */
    public function shown(array $block): array
    {
        $hidden = array_map(strval(...), (array) ($block['hidden_category_ids'] ?? []));

        return array_values(array_filter($this->menu->categories(self::CATEGORY_LIMIT), static fn (array $category): bool => ! in_array($category['category'], $hidden, true)));
    }

    /**
     * The chosen page in this language; a page taken down, not ready or without an address in the language drops the link, never a
     * dead one.
     *
     * @param  array<string, mixed>  $block
     * @return RailLink|null
     */
    private function link(array $block, string $locale): ?array
    {
        $page = $this->page($block['link_page_id'] ?? null, $locale);

        if ($page === null) {
            return null;
        }

        $label = isset($block['link_label']) && is_string($block['link_label']) && trim($block['link_label']) !== '' ? trim($block['link_label']) : (string) __('store.home.models_all', [], $locale);

        return ['url' => $page['url'], 'label' => $label, 'title' => $page['title']];
    }

    /**
     * A page a home block links to, by its public id: its address and title in this language, or null when it is taken down, not
     * ready or has no address in the language. The price tabs share it, so both blocks drop a dead link the same way.
     *
     * @return array{url: string, title: string|null}|null
     */
    public function page(mixed $publicId, string $locale): ?array
    {
        $page = is_string($publicId) && $publicId !== '' ? Page::query()->where('public_id', $publicId)->where('status', PublicationStatus::Published)->first() : null;
        $slug = $page === null ? null : Slug::query()->where('page_id', $page->id)->where('locale', $locale)->value('slug');

        if ($page === null || ! is_string($slug) || ! $this->alternates->readable($page, $locale)) {
            return null;
        }

        $translation = $page->translation($locale);
        $title = $translation instanceof PageTranslation && trim($translation->title) !== '' ? trim($translation->title) : null;

        return ['url' => $this->urls->pagePath($page, $slug, $locale), 'title' => $title];
    }
}
