<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\MenuLocation;
use App\Services\Menu\MenuRenderer;

/**
 * What the storefront shell shows for navigation: the saved menus, or the built-in fallback while a menu is not yet filled
 * in (header: root categories; footer: the fixed pages and the published company pages, so every indexable page is linked,
 * CRW-24; tab bar: home, categories, cart, account).
 */
final readonly class StoreNavigation
{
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
     * @return list<array{title: string, links: list<array<string, mixed>>}>
     */
    public function footerColumns(): array
    {
        $columns = [];

        foreach ([MenuLocation::FooterPrimary, MenuLocation::FooterSecondary] as $location) {
            foreach ($this->menus->items($location) as $item) {
                if ($item['children'] !== []) {
                    $columns[] = ['title' => $item['label'], 'links' => $item['children']];
                }
            }
        }

        return $columns !== [] ? $columns : [['title' => (string) __('seo.footer_pages'), 'links' => $this->pages->links()]];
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
