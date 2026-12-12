<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Slug;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Support\Facades\DB;

/**
 * Addresses an editor has to look at (routing.md §3, url-rules.md §5.2 and §15): content whose slug is now a reserved name (a
 * new language code, a new system page, a former admin path), and banner or menu links that still point at an old or removed
 * address. Nothing is changed here: content is never overwritten silently.
 */
final readonly class AddressReport
{
    public const string BROKEN_LINK = 'broken_link';

    public const string RESERVED = 'reserved';

    public const string MOVED_LINK = 'moved_link';

    public const string GONE_LINK = 'gone_link';

    private const array BANNER_LINK_COLUMNS = ['primary_url', 'secondary_url'];

    public function __construct(
        private ReservedNames $reserved,
        private SlugConflicts $conflicts,
        private RedirectResolver $redirects,
        private ContentLinkScanner $contents,
        private InternalLinkCheck $links,
    ) {}

    /**
     * Broken links come first.
     *
     * @return array<string, array{type: string, locale: string, address: string, holder: string, detail: string, holder_type: string|null, holder_id: int|null}>
     */
    public function rows(): array
    {
        $found = [...$this->reservedConflicts(), ...$this->staleLinks()];
        usort($found, static fn (array $one, array $other): int => ($other['type'] === self::BROKEN_LINK) <=> ($one['type'] === self::BROKEN_LINK));
        $rows = [];

        foreach ($found as $index => $row) {
            $rows['row-'.$index] = $row;
        }

        return $rows;
    }

    /**
     * @return list<array{type: string, locale: string, address: string, holder: string, detail: string, holder_type: string|null, holder_id: int|null}>
     */
    private function reservedConflicts(): array
    {
        $rows = [];
        $content = Slug::query()
            ->whereIn('slug', $this->reserved->all())
            ->where('is_reserved', false)
            ->where(static fn ($query) => $query->whereNotNull('product_id')->orWhereNotNull('category_id')->orWhereNotNull('page_id')->orWhereNotNull('post_id')->orWhereNotNull('short_link_target'))
            ->orderBy('locale')
            ->orderBy('slug')
            ->get();

        foreach ($content as $slug) {
            if ($slug->page_id !== null && ! $this->reserved->isReservedForPage($slug->slug)) {
                continue;
            }

            [$type, $name] = $this->conflicts->identify($slug, $slug->locale);
            [$holderType, $holderId] = match (true) {
                $slug->product_id !== null => ['product', $slug->product_id],
                $slug->category_id !== null => ['category', $slug->category_id],
                $slug->page_id !== null => ['page', $slug->page_id],
                $slug->post_id !== null => ['post', $slug->post_id],
                default => [null, null],
            };
            $rows[] = ['type' => self::RESERVED, 'locale' => $slug->locale, 'address' => $slug->slug, 'holder' => $type.': '.$name, 'detail' => (string) __('admin_urls.report.reserved'), 'holder_type' => $holderType, 'holder_id' => $holderId === null ? null : (int) $holderId];
        }

        return $rows;
    }

    /**
     * @return list<array{type: string, locale: string, address: string, holder: string, detail: string, holder_type: string|null, holder_id: int|null}>
     */
    private function staleLinks(): array
    {
        $rows = [];
        // The same address is written in many places (every menu, every page); it is judged once, not once per place.
        $verdicts = [];
        $banners = DB::table('banner_translations')->join('banners', 'banners.id', '=', 'banner_translations.banner_id')
            ->get(['banners.id as banner_key', 'banner_translations.locale', 'banner_translations.title', ...array_map(static fn (string $column): string => 'banner_translations.'.$column, self::BANNER_LINK_COLUMNS)]);

        foreach ($banners as $banner) {
            foreach (self::BANNER_LINK_COLUMNS as $column) {
                $this->check($rows, $verdicts, $banner->{$column}, (string) $banner->locale, __('admin_urls.report.banner').': '.$banner->title, 'banner', (int) $banner->banner_key);
            }
        }

        $items = DB::table('menu_items as i')->join('menus as m', 'm.id', '=', 'i.menu_id')->where('i.link_kind', 'url')->get(['m.id as menu_key', 'm.locale', 'i.label', 'i.url']);

        foreach ($items as $item) {
            $this->check($rows, $verdicts, $item->url, (string) $item->locale, __('admin_urls.report.menu').': '.$item->label, 'menu', (int) $item->menu_key);
        }

        foreach ($this->contents->links() as $found) {
            $this->check($rows, $verdicts, $found['link'], $found['locale'], (string) __('order_ops.links.holders.'.$found['type'], ['id' => $found['id']]), $found['type'], $found['id']);
        }

        return $rows;
    }

    /**
     * @param  list<array{type: string, locale: string, address: string, holder: string, detail: string, holder_type: string|null, holder_id: int|null}>  $rows
     * @param  array<string, array{ResolvedRedirect|null, bool}>  $verdicts  where a path leads and whether it opens, by path
     */
    private function check(array &$rows, array &$verdicts, mixed $link, string $locale, string $holder, string $holderType, int $holderId): void
    {
        $path = is_string($link) ? $this->links->pathOf($link) : null;

        if ($path === null) {
            return;
        }

        [$target, $opens] = $verdicts[$path] ??= (function () use ($path): array {
            $target = $this->redirects->resolve($path);

            return [$target, ! $target instanceof ResolvedRedirect && $this->links->opens($path)];
        })();

        if ($opens) {
            return;
        }

        [$type, $detail] = match (true) {
            ! $target instanceof ResolvedRedirect => [self::BROKEN_LINK, (string) __('order_ops.links.broken')],
            $target->isGone() => [self::GONE_LINK, (string) __('admin_urls.report.gone')],
            default => [self::MOVED_LINK, (string) __('admin_urls.report.moved', ['target' => (string) $target->targetPath])],
        };

        $rows[] = ['type' => $type, 'locale' => $locale, 'address' => (string) $link, 'holder' => $holder, 'detail' => $detail, 'holder_type' => $holderType, 'holder_id' => $holderId];
    }
}
