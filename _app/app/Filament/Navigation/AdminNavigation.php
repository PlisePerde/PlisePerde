<?php

declare(strict_types=1);

namespace App\Filament\Navigation;

use App\Filament\Support\AdminShortcuts;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;

use function Filament\Support\original_request;

use Illuminate\Contracts\Support\Htmlable;
use LogicException;

/**
 * Builds the two admin menus from AdminMenuMap: the main menu, and on a settings screen the settings menu in its place.
 * A link is shown under the same two checks as Filament's own menu: the screen registers one and the person may open it.
 */
final class AdminNavigation
{
    public function build(NavigationBuilder $builder): NavigationBuilder
    {
        if ($this->isSettingsScreen()) {
            return $builder->groups($this->settingsGroups());
        }

        return $builder->items($this->topItems())->groups($this->mainGroups());
    }

    /**
     * @return list<NavigationItem>
     */
    public function topItems(): array
    {
        return $this->screenItems(AdminMenuMap::TOP);
    }

    /**
     * @return list<NavigationGroup>
     */
    public function mainGroups(): array
    {
        return $this->groups(AdminMenuMap::main());
    }

    /**
     * The block fixed to the bottom of the main menu: the way into the settings and the own account.
     *
     * @return list<NavigationGroup>
     */
    public function pinnedGroups(): array
    {
        $groups = [];
        $settingsUrl = $this->settingsUrl();

        if ($settingsUrl !== null) {
            $groups[] = NavigationGroup::make()->items([
                NavigationItem::make((string) __('admin.menu.settings'))->icon(Heroicon::OutlinedCog6Tooth)->url($settingsUrl),
            ]);
        }

        $shortcuts = app(AdminShortcuts::class);

        return [...$groups, NavigationGroup::make((string) __('admin.navigation.groups.account'))->items([
            $shortcuts->profile(),
            ...$this->screenItems(AdminMenuMap::ACCOUNT),
            $shortcuts->backToShop(),
        ])];
    }

    /**
     * @return list<NavigationGroup>
     */
    public function settingsGroups(): array
    {
        return $this->groups(AdminMenuMap::settings());
    }

    /** The first settings screen this person may open; no new address is created for "settings". */
    public function settingsUrl(): ?string
    {
        $group = $this->settingsGroups()[0] ?? null;

        return $group === null ? null : collect($group->getItems())->first()?->getUrl();
    }

    public function isSettingsScreen(): bool
    {
        foreach (AdminMenuMap::settings() as $branch) {
            foreach ($branch->entries as $entry) {
                foreach (array_keys($entry->screens) as $screen) {
                    if (original_request()->routeIs($this->routePattern($screen))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Every link of both menus and every tab behind a shared link, with the place it sits in, for the sidebar search.
     *
     * @return list<array{title: string, place: string, url: string}>
     */
    public function searchableLinks(): array
    {
        $links = [];
        $settings = (string) __('admin.menu.settings');
        $account = (string) __('admin.navigation.groups.account');

        foreach ($this->topItems() as $item) {
            $links[] = $this->link($item, '');
        }

        foreach ([[AdminMenuMap::main(), ''], [AdminMenuMap::settings(), $settings.' › ']] as [$branches, $prefix]) {
            foreach ($branches as $branch) {
                $place = $prefix.__($branch->labelKey);

                foreach ($branch->entries as $entry) {
                    $item = $this->entryItems([$entry])[0] ?? null;

                    if ($item === null) {
                        continue;
                    }

                    $links[] = $this->link($item, $place);

                    foreach (count($tabs = $this->tabItems($entry)) > 1 && $entry->isTabbed() ? $tabs : [] as $tab) {
                        $links[] = $this->link($tab, $place.' › '.$this->text($item));
                    }
                }
            }
        }

        foreach ([app(AdminShortcuts::class)->profile(), ...$this->screenItems(AdminMenuMap::ACCOUNT)] as $item) {
            $links[] = $this->link($item, $account);
        }

        return $links;
    }

    /**
     * @return array{title: string, place: string, url: string}
     */
    private function link(NavigationItem $item, string $place): array
    {
        return ['title' => $this->text($item), 'place' => $place, 'url' => (string) $item->getUrl()];
    }

    private function text(NavigationItem $item): string
    {
        $label = $item->getLabel();

        return $label instanceof Htmlable ? $label->toHtml() : $label;
    }

    /**
     * @param  list<MenuBranch>  $branches
     * @return list<NavigationGroup>
     */
    private function groups(array $branches): array
    {
        $groups = [];

        foreach ($branches as $branch) {
            $items = $this->entryItems($branch->entries);

            if ($items !== []) {
                $groups[] = NavigationGroup::make((string) __($branch->labelKey))->items($items);
            }
        }

        return $groups;
    }

    /**
     * The tabs a screen shares with its neighbours; empty when the person may open fewer than two of them.
     *
     * @return list<NavigationItem>
     */
    public function tabsFor(Page $page): array
    {
        $current = $page instanceof ResourcePage ? $page::getResource() : $page::class;

        foreach ([...AdminMenuMap::main(), ...AdminMenuMap::settings()] as $branch) {
            foreach ($branch->entries as $entry) {
                if ($entry->isTabbed() && array_key_exists($current, $entry->screens)) {
                    $tabs = $this->tabItems($entry);

                    return count($tabs) > 1 ? $tabs : [];
                }
            }
        }

        return [];
    }

    /**
     * @return list<NavigationItem>
     */
    private function tabItems(MenuEntry $entry): array
    {
        $tabs = [];

        foreach ($entry->screens as $screen => $tabKey) {
            $item = $this->screenItem($screen);

            if ($item instanceof NavigationItem) {
                $tabs[] = $item->label((string) __((string) $tabKey))->icon(null)->activeIcon(null)->sort(count($tabs));
            }
        }

        return $tabs;
    }

    /**
     * @param  list<MenuEntry>  $entries
     * @return list<NavigationItem>
     */
    private function entryItems(array $entries): array
    {
        $items = [];

        foreach ($entries as $entry) {
            $item = $entry->isTabbed() ? $this->sharedItem($entry) : $this->screenItem(array_key_first($entry->screens));

            if ($item instanceof NavigationItem) {
                $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * One link for tabbed screens: it leads to the first tab the person may open, stays active on all of them and adds up
     * their waiting counts. Its search words carry the tab names, so the settings search finds a tab too.
     */
    private function sharedItem(MenuEntry $entry): ?NavigationItem
    {
        $open = [];

        foreach (array_keys($entry->screens) as $screen) {
            $item = $this->screenItem($screen);

            if ($item instanceof NavigationItem) {
                $open[$screen] = $item;
            }
        }

        $first = reset($open);

        if ($first === false) {
            return null;
        }

        $patterns = array_map($this->routePattern(...), array_keys($open));
        $waiting = array_sum(array_map(static fn (NavigationItem $item): int => (int) $item->getBadge(), $open));
        $badged = array_find($open, static fn (NavigationItem $item): bool => (int) $item->getBadge() > 0);
        $words = array_map(static fn (string $key): string => (string) __($key), array_values(array_filter(array_intersect_key($entry->screens, $open))));

        return NavigationItem::make((string) __((string) $entry->labelKey))
            ->icon($first->getIcon())
            ->url($first->getUrl())
            ->isActiveWhen(static fn (): bool => original_request()->routeIs(...array_merge(...array_map(static fn (string|array $pattern): array => (array) $pattern, $patterns))))
            ->badge($waiting > 0 ? (string) $waiting : null, $badged?->getBadgeColor($badged->getBadge()))
            ->extraAttributes(['data-menu-keywords' => implode(' ', $words)]);
    }

    /**
     * @param  list<class-string>  $screens
     * @return list<NavigationItem>
     */
    private function screenItems(array $screens): array
    {
        return array_values(array_filter(array_map($this->screenItem(...), $screens)));
    }

    /**
     * @param  class-string  $screen
     */
    private function screenItem(string $screen): ?NavigationItem
    {
        $screen = $this->screenClass($screen);

        if (! $screen::shouldRegisterNavigation() || ! $screen::canAccess()) {
            return null;
        }

        return $screen::getNavigationItems()[0] ?? null;
    }

    /**
     * @param  class-string  $screen
     * @return string|array<string>
     */
    private function routePattern(string $screen): string|array
    {
        return $this->screenClass($screen)::getNavigationItemActiveRoutePattern();
    }

    /**
     * @param  class-string  $screen
     * @return class-string<Page>|class-string<resource>
     */
    private function screenClass(string $screen): string
    {
        if (is_subclass_of($screen, Page::class) || is_subclass_of($screen, Resource::class)) {
            return $screen;
        }

        throw new LogicException($screen.' is neither a panel page nor a resource.');
    }
}
