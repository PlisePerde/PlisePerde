<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Services\Localization\Locales;
use App\Services\Routing\CustomerPanelPaths;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\URL;

/**
 * The equivalents of a customer panel page (ADR-0754): the same page under every language's own address, with its query. A
 * password reset link is signed for its exact address, so the other language gets its own signature with the same expiry; a link
 * whose signature does not hold is never signed anew.
 */
final readonly class PanelLanguageTargets
{
    private const string RESET_ROUTE = 'auth.password-reset.reset';

    public function __construct(private Locales $locales, private CustomerPanelPaths $paths) {}

    /**
     * @return array<string, string> language code => site-relative address
     */
    public function for(Request $request, Route $route, string $current): array
    {
        $key = $this->pageKey($request->getPathInfo(), $current);

        if ($key === null) {
            return [];
        }

        $rest = substr($request->getPathInfo(), strlen($this->paths->path($key, $current)));
        $targets = [];

        foreach ($this->locales->active() as $locale) {
            if (! in_array($locale->code, $this->paths->locales(), true)) {
                continue;
            }

            $targets[$locale->code] = $locale->code !== $current && str_ends_with((string) $route->getName(), self::RESET_ROUTE) && $request->hasValidSignature()
                ? $this->signedReset($request, $locale->code)
                : LanguageAddress::build($this->paths->path($key, $locale->code).$rest, LanguageAddress::query($request));
        }

        return $targets;
    }

    private function pageKey(string $path, string $current): ?string
    {
        $path = rtrim($path, '/').'/';

        return array_find(
            array_map(strval(...), array_keys(config()->array('urls.customer_panel'))),
            fn (string $key): bool => str_starts_with($path, $this->paths->path($key, $current)),
        );
    }

    private function signedReset(Request $request, string $target): string
    {
        $url = URL::temporarySignedRoute(
            'filament.'.$this->paths->panelId($target).'.'.self::RESET_ROUTE,
            CarbonImmutable::createFromTimestamp($request->integer('expires')),
            $request->except(['signature', 'expires']),
        );

        // Relative: the signature covers the address on the host the visitor is on.
        return parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);
    }
}
