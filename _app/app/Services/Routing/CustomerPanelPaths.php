<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Contracts\CustomerPanelPageSlugs;
use App\Services\Localization\Locales;

/**
 * The customer panel's addresses in every language (ADR-0754): `urls.customer_panel` holds the main language, which has no prefix,
 * `urls.panel_pages` every other one behind its language code. There is one panel per language; this is the single definition its
 * pages, the storefront, the messages and robots.txt read. Without a language argument the language of the request is used.
 * Every path starts and ends with `/` like any other page URL (URL-04).
 */
final readonly class CustomerPanelPaths
{
    /** Filament panel id of the main language's panel; every other language's id adds "-{code}" (`panelId()`). */
    public const string PANEL_ID = 'customer';

    private const string ID_SEPARATOR = '-';

    public static function isPanelId(?string $panelId): bool
    {
        return $panelId === self::PANEL_ID || str_starts_with((string) $panelId, self::PANEL_ID.self::ID_SEPARATOR);
    }

    /**
     * Route name patterns of every language's panel, for `routeIs()` and route name prefixes.
     *
     * @return list<string>
     */
    public static function routePatterns(): array
    {
        return ['filament.'.self::PANEL_ID.'.*', 'filament.'.self::PANEL_ID.self::ID_SEPARATOR.'*'];
    }

    /**
     * The languages the panel has addresses for, the main one first.
     *
     * @return list<string>
     */
    public function locales(): array
    {
        return [$this->defaultLocale(), ...array_values(array_map(strval(...), config()->array('store_pages.prefixed_locales')))];
    }

    public function defaultLocale(): string
    {
        return config()->string('store_pages.default_locale');
    }

    /**
     * The language the panel answers in when asked for one: the request's language without an argument, the main one for a
     * language the panel has no address in.
     */
    public function locale(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return in_array($locale, $this->locales(), true) ? $locale : $this->defaultLocale();
    }

    /**
     * The language a message to a member links to: their own while it is switched on, the main one otherwise.
     */
    public function memberLocale(?string $preferred): string
    {
        $locale = $this->locale($preferred);

        return $locale === $this->defaultLocale() || rescue(static fn (): bool => app(Locales::class)->isActive($locale), false, false) ? $locale : $this->defaultLocale();
    }

    public function panelId(?string $locale = null): string
    {
        $locale = $this->locale($locale);

        return $locale === $this->defaultLocale() ? self::PANEL_ID : self::PANEL_ID.self::ID_SEPARATOR.$locale;
    }

    public function localeOfPanel(?string $panelId): string
    {
        if (! self::isPanelId($panelId) || $panelId === self::PANEL_ID) {
            return $this->defaultLocale();
        }

        return $this->locale(substr((string) $panelId, strlen(self::PANEL_ID.self::ID_SEPARATOR)));
    }

    public function signIn(?string $locale = null): string
    {
        return $this->path('login', $locale);
    }

    public function account(?string $locale = null): string
    {
        return $this->path('account', $locale);
    }

    public function orders(?string $locale = null): string
    {
        return $this->path('orders', $locale);
    }

    public function returns(?string $locale = null): string
    {
        return $this->path('returns', $locale);
    }

    public function serviceRequests(?string $locale = null): string
    {
        return $this->path('service_requests', $locale);
    }

    public function register(?string $locale = null): string
    {
        return $this->path('register', $locale);
    }

    public function passwordRequest(?string $locale = null): string
    {
        return $this->path('password_request', $locale);
    }

    public function passwordReset(?string $locale = null): string
    {
        return $this->path('password_reset', $locale);
    }

    public function profile(?string $locale = null): string
    {
        return $this->path('profile', $locale);
    }

    public function signOut(?string $locale = null): string
    {
        return $this->path('sign_out', $locale);
    }

    public function invoices(?string $locale = null): string
    {
        return $this->path('invoices', $locale);
    }

    /**
     * The signed-in member's overview, a guest's sign-in page otherwise.
     */
    public function accountOrSignIn(bool $signedIn, ?string $locale = null): string
    {
        return $signedIn ? $this->account($locale) : $this->signIn($locale);
    }

    /**
     * Every page of the customer panel in every switched-on language, all of them private (CP-13, URL-66): the configured addresses
     * and the first segment of every page the main panel registers, so a new page needs no list here (SR-10). One path per first
     * segment; it covers the ones below it.
     *
     * @return list<string>
     */
    public function disallowed(): array
    {
        $keys = array_map(strval(...), array_keys(config()->array('urls.customer_panel')));
        $paths = [];

        foreach ($this->locales() as $locale) {
            if ($this->memberLocale($locale) === $locale) {
                array_push($paths, ...array_map(fn (string $key): string => $this->path($key, $locale), $keys));
            }
        }

        foreach (app(CustomerPanelPageSlugs::class)->firstSegments() as $segment) {
            $paths[] = '/'.$segment.'/';
        }

        return array_values(array_unique($paths));
    }

    /**
     * The page's own slug in the language, without the language code.
     */
    public function slug(string $key, ?string $locale = null): string
    {
        $locale = $this->locale($locale);

        return $locale === $this->defaultLocale()
            ? config()->string('urls.customer_panel.'.$key)
            : config()->string('urls.panel_pages.'.$key.'.'.$locale);
    }

    /**
     * The slug in every language, for rules that read a single path segment.
     *
     * @return list<string>
     */
    public function slugs(string $key): array
    {
        return array_values(array_unique(array_map(fn (string $locale): string => $this->slug($key, $locale), $this->locales())));
    }

    /**
     * The address as a route is registered with it: "hesabim", "en/my-account".
     */
    public function address(string $key, ?string $locale = null): string
    {
        $locale = $this->locale($locale);

        return ($locale === $this->defaultLocale() ? '' : $locale.'/').$this->slug($key, $locale);
    }

    public function path(string $key, ?string $locale = null): string
    {
        return '/'.$this->address($key, $locale).'/';
    }
}
