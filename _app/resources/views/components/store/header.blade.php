@props(['menu' => [], 'cartCount' => 0, 'cartUrl' => '#', 'accountUrl' => null, 'searchUrl' => null, 'homeUrl' => null, 'liveSearch' => true, 'minimal' => false, 'alternates' => [], 'sticky' => true])

@php
    $general = app(\App\Settings\GeneralSettings::class);
    $homeUrl ??= app(\App\Services\Routing\ContentUrl::class)->home();
    $accountUrl ??= url(app(\App\Services\Routing\CustomerPanelPaths::class)->accountOrSignIn(auth()->check()));
    $searchUrl ??= app(\App\Services\Routing\StorePages::class)->url('search');
    $menu = $menu === [] ? app(\App\Services\Store\StoreNavigation::class)->header() : $menu;
    // The products under a category item of the menu (ADR-0769): the panel is only printed while the panel setting allows it.
    $menuProducts = app(\App\Settings\AppearanceSettings::class)->menu_products_enabled;
    $menuProductsOptions = ['openDelay' => config()->integer('store.header_preview.open_delay_ms'), 'closeDelay' => config()->integer('store.header_preview.close_delay_ms')];
    // The highlighted link at the end of the main menu (ADR-0828), written under Settings › Appearance.
    $highlight = app(\App\Services\Store\HeaderHighlight::class)->current(app()->getLocale(), request()->getPathInfo());
@endphp

<header {{ $attributes->class('store-header relative hidden border-b border-border bg-surface lg:block') }} @if ($sticky && ! $minimal) data-sticky-menu @endif>
    @unless ($minimal)
        <x-store.topbar :alternates="$alternates" />
    @endunless
    <div class="container-page">
        <div class="store-header-frame">
            <div @class(['store-header-bar' => ! $minimal, 'flex min-h-header flex-wrap items-center gap-x-8 gap-y-2 py-2' => $minimal])>
                <x-store.link :href="$homeUrl" class="store-header-brand tap type-page-title flex min-w-0 items-center gap-2 break-words">
                    <x-store.brand-mark class="h-12 max-w-56" />
                </x-store.link>
                @if ($minimal)
                    {{-- Checkout: a plain bar, no menu to leave the form by accident (accessibility.md landmarks). --}}
                    <div class="flex-1"></div>
                    <x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('cart')" class="tap type-body inline-flex min-w-0 items-center gap-2"><x-store.icon name="arrow-left" />{{ __('storefront_states.back_to_cart') }}</x-store.link>
                @else
                    <div class="store-header-search flex min-w-0 justify-center" data-header-search>
                        @if ($liveSearch)
                            <div class="w-full"><livewire:store.search-box :defer-popular="true" /></div>
                        @else
                            <x-store.link :href="$searchUrl" class="tap inline-flex size-11 items-center justify-center" :aria-label="__('store.search')"><x-store.icon name="magnifying-glass" /></x-store.link>
                        @endif
                    </div>
                    <div class="store-header-actions" data-header-actions>
                        @auth
                            <livewire:store.notification-bell />
                        @endauth
                        <x-store.header-flyout name="account" :label="__('store_header.account.label')" :tap-opens="true" width="narrow">
                            <x-slot:trigger>
                                <x-store.link :href="$accountUrl" :prefetch="false" class="tap inline-flex size-11 items-center justify-center hover:bg-surface-sunken" :aria-label="__('store.account')" data-flyout-trigger aria-controls="header-flyout-account" aria-expanded="false" x-bind:aria-expanded="shown"><x-store.icon name="user" /></x-store.link>
                            </x-slot:trigger>
                            @auth
                                <livewire:store.account-menu />
                            @else
                                <x-store.account-links />
                            @endauth
                        </x-store.header-flyout>
                        <x-store.header-flyout name="favorites" :label="__('store_header.favorites.label')">
                            <x-slot:trigger>
                                <x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('favorites')" class="tap inline-flex size-11 items-center justify-center hover:bg-surface-sunken" :aria-label="__('store.favorites.title')" data-flyout-trigger aria-controls="header-flyout-favorites" aria-expanded="false" x-bind:aria-expanded="shown"><x-store.icon name="heart" /></x-store.link>
                            </x-slot:trigger>
                            <livewire:store.favorites-preview />
                        </x-store.header-flyout>
                        <livewire:store.mini-cart />
                    </div>
                @endif
            </div>
        </div>
    </div>
    @unless ($minimal)
    {{-- On a wide screen the menu row leaves the header with the scroll and stays at the top of the window as a frosted bar (header.css, sticky-menu.js); the slot keeps its place in the page. --}}
    <div class="header-menu-slot" data-menu-slot>
    <div class="header-menu-bar border-t border-border" data-menu-bar>
        <div class="container-page">
        <nav aria-label="{{ __('store.main_menu') }}" @if ($menuProducts) x-data="mainMenu(@js($menuProductsOptions))" class="relative" @endif>
            {{-- The highlighted link (ADR-0828) is a column of its own on the right; header.css decides how much of it the row has room for. --}}
            <div class="header-menu-row">
            <ul role="list" class="flex flex-wrap items-center justify-between gap-x-6" data-main-menu>
                @foreach ($menu as $item)
                    @php($wide = ($item['wide'] ?? false) && ! empty($item['children']))
                    <li class="group flex items-center {{ $wide ? '' : 'relative' }}" @if (! empty($item['children'])) x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" @elseif ($menuProducts && ($item['category'] ?? null) !== null) data-menu-category="{{ $item['category'] }}" @endif>
                        <x-store.link :href="$item['url']" :aria-current="($item['active'] ?? false) ? 'page' : null" :target="($item['new_tab'] ?? false) ? '_blank' : null" :rel="($item['external'] ?? false) ? 'noopener' : null" class="tap type-label inline-flex min-w-0 items-center {{ ($item['active'] ?? false) ? 'selected-underline text-text-strong' : 'text-text-muted hover:text-text-strong' }} {{ ($item['danger'] ?? false) ? 'text-danger!' : '' }}">{{ $item['header_label'] ?? $item['label'] }}</x-store.link>
                        @if (! empty($item['children']))
                            {{-- A screen without hover cannot open the list by pointing, so it gets its own button (PWA-17). --}}
                            <button type="button" class="tap hidden w-11 items-center justify-center [@media(hover:none)]:inline-flex" aria-expanded="false" x-bind:aria-expanded="open" x-on:click="open = ! open" aria-label="{{ __('storefront_states.submenu', ['name' => $item['label']]) }}" data-submenu-toggle><x-store.icon name="chevron-down" size="size-4" /></button>
                            @if ($wide)
                                <x-store.mega-panel :item="$item" />
                            @else
                            <ul role="list" x-bind:class="{ 'flex!': open }" class="absolute top-full inset-s-0 z-(--z-shell) hidden min-w-56 flex-col border border-border bg-surface group-focus-within:flex group-hover:flex">
                                @foreach ($item['children'] as $child)
                                    <li><x-store.link :href="$child['url']" :target="($child['new_tab'] ?? false) ? '_blank' : null" :rel="($child['external'] ?? false) ? 'noopener' : null" class="tap flex items-center px-4 type-body hover:text-text-strong">{{ $child['label'] }}</x-store.link></li>
                                @endforeach
                            </ul>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($highlight !== null)
                <div data-header-highlight>
                    <x-store.link :href="$highlight['url']" :aria-current="$highlight['active'] ? 'page' : null" :title="$highlight['label']" class="header-highlight tap type-label">
                        <span class="header-highlight-icon"><x-store.icon name="swatch" size="sm" /></span><span class="header-highlight-label">{{ $highlight['label'] }}</span>
                    </x-store.link>
                </div>
            @endif
            </div>
            @if ($menuProducts)
                <div id="main-menu-products" x-ref="panel" x-show="shown" x-cloak role="group" tabindex="-1" aria-label="{{ __('store.main_menu') }}" class="main-menu-products" data-menu-products-panel>
                    <div class="header-flyout-surface"><livewire:store.menu-products /></div>
                </div>
            @endif
        </nav>
        </div>
    </div>
    </div>
    @endunless
</header>
