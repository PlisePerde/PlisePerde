<?php

declare(strict_types=1);

namespace App\Services\Store;

/**
 * Names of the persisted app shell bars (PWA-08, ARC-01-0041). wire:navigate keeps the old element while the name matches, so the name
 * covers everything the server printed into the bar that must not survive a change (language, brand, links); the active tab
 * and the cart count are left out because the browser moves them.
 */
final readonly class ShellPersistKey
{
    public function appBar(string $locale, string $brand, string $homeUrl, ?string $logo, bool $signedIn): string
    {
        return $this->name('shell-app-bar', [$locale, $brand, $homeUrl, $logo, $signedIn]);
    }

    /**
     * @param  list<array<string, mixed>>  $tabs
     */
    public function tabBar(string $locale, array $tabs): string
    {
        $links = array_map(static fn (array $tab): array => [$tab['label'], $tab['url'], $tab['icon']], $tabs);

        return $this->name('shell-tab-bar', [$locale, $links]);
    }

    /**
     * The phone cart sheet: its lines follow the cart-updated event, so only the language (printed labels) names it.
     */
    public function miniCart(string $locale): string
    {
        return $this->name('shell-mini-cart', [$locale]);
    }

    /**
     * The cookie banner: it prints its words in the page language, so the language names it.
     */
    public function cookieConsent(string $locale): string
    {
        return $this->name('cookie-consent', [$locale]);
    }

    /**
     * @param  array<int, mixed>  $content
     */
    private function name(string $bar, array $content): string
    {
        return $bar.'-'.hash('xxh128', json_encode($content, JSON_THROW_ON_ERROR));
    }
}
