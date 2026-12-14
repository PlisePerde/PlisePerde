<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Data\Media\ResponsiveImage;
use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Cache\RequestMemo;
use App\Services\Media\ResponsiveImages;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CurrentPath;
use App\Services\Routing\StorePages;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Turns a saved menu into storefront links. A target that is not published, has no text or no address in the language is
 * left out, so a menu never links to a 404; a parent that drops takes its children with it.
 */
final readonly class MenuRenderer
{
    public function __construct(private ContentUrl $urls, private RequestMemo $memo) {}

    /**
     * @return list<array{label: string, url: string, active: bool, new_tab: bool, external: bool, route: ?string, order: int, icon: ?string, wide: bool, category: ?string, picture: ?ResponsiveImage, children: list<array{label: string, url: string, active: bool, new_tab: bool, external: bool, route: ?string, order: int, picture: ?ResponsiveImage}>}>
     */
    public function items(MenuLocation $location, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $current = CurrentPath::get();

        // The header menu is printed in the header, the drawer and the tab bar of the same page: built once per request.
        return $this->memo->remember(implode(':', ['menu', $location->value, $locale, $current]), fn (): array => $this->build($location, $locale, $current));
    }

    /**
     * Whether a linked record appears in this language: published, translated and (pages, posts) marked ready, with an
     * address. The storefront and the panel warning (ICR-13) ask the same question.
     */
    public function targetIsShown(MenuLinkKind $kind, int $id, string $locale): bool
    {
        return in_array($kind, [MenuLinkKind::Product, MenuLinkKind::Category, MenuLinkKind::Page, MenuLinkKind::Post], true)
            && $this->shown($kind, [$id], $locale) !== []
            && Slug::query()->where('locale', $locale)->where($kind->column(), $id)->exists();
    }

    /**
     * The saved tree as the storefront would read it; an item it hides has no address (BS-01).
     *
     * @return list<array{label: string, url: string|null, child: bool}>
     */
    public function preview(Menu $menu): array
    {
        $items = $menu->items()->get();
        $addresses = $this->addresses($items, $menu->locale);
        $rows = [];

        foreach ($items->whereNull('parent_id') as $item) {
            $url = $this->url($item, $addresses, $menu->locale);
            $rows[] = ['label' => $item->label, 'url' => $url, 'child' => false];

            foreach ($items->where('parent_id', $item->id) as $child) {
                // A hidden parent takes its children with it.
                $rows[] = ['label' => $child->label, 'url' => $url === null ? null : $this->url($child, $addresses, $menu->locale), 'child' => true];
            }
        }

        return $rows;
    }

    /**
     * How many saved items of a menu the storefront currently hides because their target is not shown in its language.
     */
    public function hiddenCount(Menu $menu): int
    {
        return count($this->hiddenLabels($menu));
    }

    /**
     * The labels of the saved items the storefront currently hides (the admin tooltip names them).
     *
     * @return list<string>
     */
    public function hiddenLabels(Menu $menu): array
    {
        // The list asks for the count and for the tooltip of every row; one lookup serves both (a write empties the memo).
        return $this->memo->remember('menu-hidden:'.$menu->id.':'.$menu->locale, function () use ($menu): array {
            $items = $menu->items()->get();
            $addresses = $this->addresses($items, $menu->locale);

            $hidden = $items->filter(static fn (MenuItem $item): bool => ! in_array($item->link_kind, [MenuLinkKind::Url, MenuLinkKind::Route], true)
                && ! isset($addresses[$item->link_kind->value][(int) $item->{$item->link_kind->column()}]));

            return array_values($hidden->map(static fn (MenuItem $item): string => $item->label)->all());
        });
    }

    /**
     * @return list<array{label: string, url: string, active: bool, new_tab: bool, external: bool, route: ?string, order: int, icon: ?string, wide: bool, category: ?string, picture: ?ResponsiveImage, children: list<array{label: string, url: string, active: bool, new_tab: bool, external: bool, route: ?string, order: int, picture: ?ResponsiveImage}>}>
     */
    private function build(MenuLocation $location, string $locale, string $current): array
    {
        // The shell asks for the header, both footer menus and the tab bar: one read serves them all.
        $menu = $this->memo->remember('menus:'.$locale, static fn (): EloquentCollection => Menu::query()->with('items')->where('locale', $locale)->get())
            ->first(static fn (Menu $menu): bool => $menu->location_key === $location);

        if (! $menu instanceof Menu) {
            return [];
        }

        $items = $menu->items;
        $addresses = $this->addresses($items, $locale);
        $pictureIds = $items->pluck('picture_media_id')->filter()->unique()->values()->all();
        $pictures = $pictureIds === [] ? collect() : Media::query()->whereIn('id', $pictureIds)->whereNull('trashed_at')->get()->keyBy('id');
        // The public id of a shown category item: the main menu asks for that category's products when the item is pointed at (ADR-0769).
        $categoryIds = array_keys($addresses[MenuLinkKind::Category->value] ?? []);
        $categoryPublicIds = $categoryIds === [] ? [] : Category::query()->whereIn('id', $categoryIds)->pluck('public_id', 'id')->all();
        $nodes = [];

        foreach ($items->whereNull('parent_id') as $item) {
            $url = $this->url($item, $addresses, $locale);

            if ($url === null) {
                continue;
            }

            $children = [];

            foreach ($items->where('parent_id', $item->id) as $child) {
                $childUrl = $this->url($child, $addresses, $locale);

                if ($childUrl !== null) {
                    $children[] = $this->node($child, $childUrl, $current) + ['picture' => app(ResponsiveImages::class)->for($pictures->get($child->picture_media_id))];
                }
            }

            $nodes[] = [...$this->node($item, $url, $current), 'picture' => app(ResponsiveImages::class)->for($pictures->get($item->picture_media_id)), 'icon' => $item->icon_key, 'wide' => $item->is_wide, 'category' => $item->link_kind === MenuLinkKind::Category ? ($categoryPublicIds[(int) $item->category_id] ?? null) : null, 'children' => $children];
        }

        return $nodes;
    }

    /**
     * @return array{label: string, url: string, active: bool, new_tab: bool, external: bool, route: ?string, order: int}
     */
    private function node(MenuItem $item, string $url, string $current): array
    {
        return [
            'label' => $item->label,
            'url' => $url,
            'active' => $url === $current,
            'new_tab' => $item->opens_new_tab,
            'external' => str_starts_with($url, 'https://'),
            'route' => $item->route_key,
            'order' => $item->sort_order,
        ];
    }

    /**
     * @param  array<string, array<int, string>>  $addresses
     */
    private function url(MenuItem $item, array $addresses, string $locale): ?string
    {
        return match ($item->link_kind) {
            MenuLinkKind::Url => $item->url,
            MenuLinkKind::Route => $this->route((string) $item->route_key, $locale),
            default => isset($addresses[$item->link_kind->value][(int) $item->{$item->link_kind->column()}])
                ? $this->urls->path($addresses[$item->link_kind->value][(int) $item->{$item->link_kind->column()}], $locale)
                : null,
        };
    }

    private function route(string $key, string $locale): ?string
    {
        $name = app(StorePages::class)->name($key, $locale);

        // Every storefront page address ends with "/" (YON-07); the named routes are registered without it.
        return Route::has($name) ? rtrim(route($name, [], false), '/').'/' : null;
    }

    /**
     * The address (slug) of every linked, shown target in this language, per kind and id; one query pair per kind.
     *
     * @param  Collection<int, MenuItem>  $items
     * @return array<string, array<int, string>>
     */
    private function addresses(Collection $items, string $locale): array
    {
        $addresses = [];

        foreach ([MenuLinkKind::Product, MenuLinkKind::Category, MenuLinkKind::Page, MenuLinkKind::Post] as $kind) {
            $ids = $items->where('link_kind', $kind)->pluck($kind->column())->filter()->unique()->all();
            $ids = array_values(array_map(intval(...), $ids));

            if ($ids === []) {
                continue;
            }

            $shown = $this->shown($kind, $ids, $locale);
            $addresses[$kind->value] = Slug::query()->where('locale', $locale)->whereIn($kind->column(), $shown)->pluck('slug', $kind->column())->all();
        }

        return $addresses;
    }

    /**
     * @param  list<int>  $ids
     * @return list<int>
     */
    private function shown(MenuLinkKind $kind, array $ids, string $locale): array
    {
        $model = match ($kind) {
            MenuLinkKind::Product => Product::query(),
            MenuLinkKind::Category => Category::query(),
            MenuLinkKind::Page => Page::query(),
            default => Post::query(),
        };

        $query = $model->whereIn('id', $ids)->where('status', PublicationStatus::Published->value);

        $query->whereHas('translations', static function ($translations) use ($kind, $locale): void {
            $translations->where('locale', $locale);

            if ($kind === MenuLinkKind::Page || $kind === MenuLinkKind::Post) {
                $translations->where('is_ready', true);
            }
        });

        return array_values(array_map(intval(...), $query->pluck('id')->all()));
    }
}
