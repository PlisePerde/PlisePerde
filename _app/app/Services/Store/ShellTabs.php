<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Routing\ContentUrl;
use App\Services\Routing\CurrentPath;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\StorePages;

/**
 * The bottom tab bar of the phone shell (PWA-02): the saved menu, or the built-in four tabs — home, categories (a bottom sheet),
 * cart and account. Search lives in the app bar (ADR-0760).
 */
final readonly class ShellTabs
{
    public const string CATEGORY_SHEET = 'shell-categories';

    public function __construct(private StoreNavigation $navigation, private ContentUrl $urls, private StorePages $pages, private CustomerPanelPaths $account) {}

    /**
     * @param  list<array{label: string, name: string, url: string, active: bool}>  $categories
     * @return list<array<string, mixed>>
     */
    public function for(string $pageType, array $categories, int $cartCount): array
    {
        $saved = $this->navigation->tabs($cartCount);

        $home = $this->urls->home();
        $system = [
            ['label' => __('store.cart.title'), 'url' => $this->pages->url('cart'), 'icon' => 'shopping-bag', 'badge' => $cartCount, 'cart' => true, 'route' => config('menus.cart_route'), 'active' => $pageType === 'cart'],
            ['label' => __('store.account'), 'url' => url($this->account->accountOrSignIn(auth()->check())), 'icon' => 'user', 'active' => $pageType === 'account'],
        ];

        if ($saved !== []) {
            return $this->savedWithSystemTabs($saved, $system);
        }

        return [
            ['label' => __('store.tabs.home'), 'url' => $home, 'icon' => 'home', 'active' => CurrentPath::get() === $home],
            ['label' => __('store.tabs.categories'), 'url' => $categories[0]['url'] ?? $home, 'icon' => 'squares-2x2', 'sheet' => $categories === [] ? null : self::CATEGORY_SHEET, 'active' => $pageType === 'category'],
            ...$system,
        ];
    }

    /**
     * The saved menu never hides cart and account (PWA-02): the system tabs the menu lacks are appended and the
     * saved items give way so the bar keeps its five-tab limit.
     *
     * @param  list<array<string, mixed>>  $saved
     * @param  list<array<string, mixed>>  $system
     * @return list<array<string, mixed>>
     */
    private function savedWithSystemTabs(array $saved, array $system): array
    {
        $savedRoutes = array_column($saved, 'route');
        $missing = array_values(array_filter($system, static fn (array $tab): bool => ! in_array($tab['route'] ?? null, $savedRoutes, true)));
        $room = max(config()->integer('menus.mobile_tab_limit') - count($missing), 0);

        return [...array_slice($saved, 0, $room), ...$missing];
    }
}
