<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Models\Product;
use App\Services\Localization\Locales;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Routing\StorePages;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Where a switch of language leads from the page being shown: the equivalent of that same page in every active language that has
 * one, with its query. A language without an entry has no equivalent; nothing else is offered in its place. The answer depends
 * only on the address, so it is the same for every copy of a cached page.
 */
final readonly class LanguageTargets
{
    private const string ATTRIBUTE = 'store.language_targets';

    private const string PANEL_ROUTES = 'filament.';

    public function __construct(
        private Locales $locales,
        private ContentLanguageTargets $content,
        private FixedPageLanguageTargets $fixed,
        private ProductQueryNames $productNames,
        private StorePages $pages,
        private PanelLanguageTargets $panel,
    ) {}

    /**
     * @return array<string, string> language code => site-relative address; always holds the current language
     */
    public function for(Request $request): array
    {
        $current = app()->getLocale();
        $key = self::ATTRIBUTE.'.'.$current;
        $targets = $request->attributes->get($key);

        if (! is_array($targets)) {
            // An error page must still be drawn when the addresses cannot be read: it then offers no other language.
            $targets = rescue(fn (): array => $this->resolve($request, $current), []);
            $targets[$current] = LanguageAddress::current($request);
            $request->attributes->set($key, $targets);
        }

        /** @var array<string, string> $targets */
        return $targets;
    }

    /**
     * For the pages that rewrite their own query in the browser (the product wizard, the product finder): how the parameter names
     * of that query read in every other language. Null for every other page.
     *
     * @return array<string, array<string, string>>|null language code => current name => name there
     */
    public function liveQueryNames(Request $request): ?array
    {
        $current = app()->getLocale();
        $name = $request->route()?->getName();
        $isFinder = $name === $this->pages->name('finder', $current);

        if (! $isFinder && ($name !== 'content' || ! $this->content->content($request, $current) instanceof Product)) {
            return null;
        }

        $names = [];

        foreach ($this->locales->codes() as $code) {
            $names[$code] = $isFinder || $code === $current ? [] : $this->productNames->between($current, $code);
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    private function resolve(Request $request, string $current): array
    {
        $route = $request->route();
        $name = $route instanceof Route ? $route->getName() : null;

        if (! $route instanceof Route || $name === null) {
            return [];
        }

        // The customer panel exists in every language (ADR-0754); the staff panel in the main one only.
        if (str_starts_with($name, self::PANEL_ROUTES)) {
            return CustomerPanelPaths::isPanelId(explode('.', $name)[1] ?? null) ? $this->panel->for($request, $route, $current) : [];
        }

        return $name === 'content' ? $this->content->for($request, $current) : $this->fixed->for($request, $route, $current);
    }
}
