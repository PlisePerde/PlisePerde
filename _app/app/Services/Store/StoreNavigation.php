<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\MenuLocation;
use App\Services\Content\LinkTarget;
use App\Services\Menu\MenuRenderer;

/**
 * What the storefront shell shows for navigation: the saved menus, or the built-in fallback while a menu is not yet filled
 * in (header: root categories; footer: the fixed pages and the published company pages, so every indexable page is linked,
 * CRW-24; tab bar: home, categories, cart, account).
 */
final readonly class StoreNavigation
{
    /** Free places in a row of footer groups that stay empty; a larger gap is not a place but a typing slip. */
    private const int MAX_FREE_PLACES = 11;

    public function __construct(private MenuRenderer $menus, private StoreMenu $categories, private FooterPageLinks $pages) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function header(): array
    {
        $items = $this->menus->items(MenuLocation::Header);

        return $items !== [] ? $items : $this->categories->categories(config()->integer('menus.header_category_limit'));
    }

    /**
     * The links on the left of the strip above the header; empty until the top bar menu is filled in.
     *
     * @return list<array<string, mixed>>
     */
    public function topBar(): array
    {
        return $this->menus->items(MenuLocation::TopBar);
    }

    /**
     * Footer columns from both footer menus: a top-level item is the heading, its children the links.
     *
     * @return list<array{title: string, url: string|null, links: list<array<string, mixed>>, spacer: bool}>
     */
    public function footerColumns(): array
    {
        $columns = $this->footerMenuColumns();

        return $columns !== [] ? $columns : [['title' => (string) __('seo.footer_pages'), 'url' => null, 'links' => $this->pages->links(), 'spacer' => false]];
    }

    /**
     * The link groups of the primary footer menu only: no built-in page list stands in while it is empty. A place the menu leaves free
     * (the groups are numbered from 0 and one is missing) comes back as an empty column, so the groups keep the place they were given.
     *
     * @return list<array{title: string, url: string|null, links: list<array<string, mixed>>, spacer: bool}>
     */
    public function footerMenuColumns(): array
    {
        $columns = [];
        $next = 0;

        foreach ($this->menus->items(MenuLocation::FooterPrimary) as $item) {
            if ($item['children'] === []) {
                continue;
            }

            for ($free = min(self::MAX_FREE_PLACES, $item['order'] - $next); $free > 0; $free--) {
                $columns[] = ['title' => '', 'url' => null, 'links' => [], 'spacer' => true];
            }

            $next = $item['order'] + 1;
            $columns[] = $this->group($item);
        }

        return $columns;
    }

    /**
     * The service-region strip under the footer columns: the first group of the secondary footer menu, or null while it is empty.
     *
     * @return array{title: string, url: string|null, links: list<array<string, mixed>>, spacer: bool}|null
     */
    public function footerRegionStrip(): ?array
    {
        foreach ($this->menus->items(MenuLocation::FooterSecondary) as $item) {
            if ($item['children'] !== []) {
                return $this->group($item);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{title: string, url: string|null, links: list<array<string, mixed>>, spacer: bool}
     */
    private function group(array $item): array
    {
        return ['title' => (string) $item['label'], 'url' => $item['url'] === LinkTarget::PLACEHOLDER ? null : (string) $item['url'], 'links' => array_values((array) $item['children']), 'spacer' => false];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tabs(int $cartCount): array
    {
        return array_map(
            static fn (array $item): array => [
                'label' => $item['label'], 'url' => $item['url'], 'icon' => $item['icon'] ?? 'home', 'route' => $item['route'], 'active' => $item['active'],
                'cart' => $item['route'] === config('menus.cart_route'),
                'badge' => $item['route'] === config('menus.cart_route') ? $cartCount : 0,
            ],
            $this->menus->items(MenuLocation::MobileTab),
        );
    }
}
