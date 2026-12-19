@props(['title', 'backUrl' => null, 'homeUrl' => null, 'cartCount' => 0, 'shareable' => true])

@php
    $homeUrl ??= app(\App\Services\Routing\ContentUrl::class)->home();
    $storePages = app(\App\Services\Routing\StorePages::class);
    $searchUrl = $storePages->url('search');
    $cartUrl = $storePages->url('cart');
    $cartName = (string) __('store.cart.title');
    $cartLabel = (string) __('storefront_states.cart_tab', ['label' => $cartName]);
    $cartMarkup = app(\App\Services\Cart\CartCountMarkup::class);
@endphp

{{--
    Menu (or back), brand, then search and cart at the far end (ADR-0760). In the installed app (PWA-43) inner pages get back
    instead of the menu and share stands in for the missing browser toolbar. The bar persists across wire:navigate swaps (PWA-08),
    so what differs per page is decided by the <body> attributes of the current page, never by server conditionals here.
--}}
<header x-data="appSearch" x-on:keydown.escape="shut(true)" x-on:click.outside="shut()" {{ $attributes->class('shell-app-bar sticky top-0 z-(--z-shell) flex min-h-[calc(var(--spacing-app-bar)+env(safe-area-inset-top))] pt-[env(safe-area-inset-top)] items-center border-b border-border bg-surface lg:hidden') }}>
    @if ($backUrl !== null)
        <x-store.link :href="$backUrl" class="tap inline-flex app-bar-control size-11 items-center justify-center" :aria-label="__('store.back')"><x-store.icon name="arrow-left" /></x-store.link>
    @else
        <button type="button" x-data x-on:click="history.length > 1 ? history.back() : window.location.assign(@js($homeUrl))" data-shell-back class="tap hidden app-bar-control size-11 items-center justify-center standalone:inline-flex [body[data-page-type=checkout]_&]:inline-flex [body[data-page-type=home]_&]:hidden" aria-label="{{ __('store.back') }}"><x-store.icon name="arrow-left" /></button>
        <button type="button" x-data x-on:click="$dispatch('open-shell-menu', { trigger: $el })" aria-haspopup="dialog" data-shell-menu class="tap inline-flex app-bar-control size-11 items-center justify-center standalone:hidden app-bar-aside [body[data-page-type=home]_&]:inline-flex" aria-label="{{ __('product_page.shell.open_menu') }}"><x-store.icon name="bars-3" /></button>
    @endif
    <x-store.link :href="$homeUrl" data-shell-brand :title="$title" class="tap type-card-title flex min-w-0 flex-1 items-center overflow-hidden px-1 app-bar-aside [header[data-compact]_&]:hidden"><x-store.brand-mark class="h-9.5 min-w-0 max-w-full wrap-anywhere" /></x-store.link>
    {{-- The visual copy of the page title once the header scrolled away (PH-10) and the title of the checkout bar; the h1 stays the only heading. --}}
    <p aria-hidden="true" data-shell-title class="type-card-title hidden min-w-0 flex-1 truncate px-1 [body[data-page-type=checkout]_&]:block [header[data-compact]_&]:block"></p>
    @if ($shareable)
        <button type="button" data-shell-share class="tap hidden app-bar-control size-11 items-center justify-center standalone:inline-flex [body[data-shareable=no]_&]:hidden [body[data-page-type=home]_&]:hidden" aria-label="{{ __('store.pwa.share') }}"><x-store.icon name="share" /></button>
    @endif
    @auth
        <div class="app-bar-aside flex"><livewire:store.notification-bell placement="bar" /></div>
    @endauth
    {{-- A plain link without scripts; with them it opens the search field right under the bar. --}}
    <x-store.link :href="$searchUrl" :prefetch="false" x-ref="opener" x-on:click.prevent="toggle()" x-bind:aria-expanded="searching" aria-expanded="false" aria-controls="app-bar-search" data-shell-search class="tap inline-flex app-bar-control size-11 items-center justify-center active:bg-surface-sunken app-bar-aside" aria-label="{{ __('store.search') }}"><x-store.icon name="magnifying-glass" /></x-store.link>
    <x-store.link :href="$cartUrl" :prefetch="false" x-on:click="if (document.querySelector('[data-shell-cart-count]') && ! ['cart', 'checkout'].includes(document.body.dataset.pageType)) { $event.preventDefault(); $dispatch('open-mini-cart') }" data-shell-cart :data-cart-label="$cartLabel" :data-cart-name="$cartName" :aria-label="$cartMarkup->linkName($cartName, $cartCount)" class="tap relative inline-flex app-bar-control size-11 items-center justify-center active:bg-surface-sunken app-bar-aside">
        <x-store.icon name="shopping-bag" />
        <span aria-hidden="true" data-cart-badge {{ $cartMarkup->hidden($cartCount) }} class="type-data absolute top-1 inset-e-0 bg-action-primary px-1 text-action-primary-fg"><span data-cart-badge-count>{{ $cartMarkup->number($cartCount) }}</span></span>
    </x-store.link>
    {{ $slot }}
    <div id="app-bar-search" x-ref="panel" hidden data-shell-search-panel class="shell-search-panel absolute inset-x-0 top-full border-b border-border bg-surface p-3">
        <livewire:store.search-box placement="bar" :defer-popular="true" />
    </div>
</header>
