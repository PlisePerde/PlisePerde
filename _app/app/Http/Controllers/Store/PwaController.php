<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Appearance\BrandColour;
use App\Services\Cache\DeployStamp;
use App\Services\Localization\Locales;
use App\Services\Pwa\PwaIcons;
use App\Services\Pwa\PwaScreenshots;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\StoreMenu;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * PWA delivery (docs/05-storefront/mobile-pwa.md PWA-28…PWA-36): the manifest per language, the service worker with its
 * required headers, and the offline page. No brand name is written here; everything comes from settings.
 */
final readonly class PwaController
{
    public function __construct(private Locales $locales, private ContentUrl $urls, private GeneralSettings $general) {}

    public function manifest(StorePages $pages, StoreMenu $menu, PwaIcons $icons, PwaScreenshots $shots, ?string $locale = null): JsonResponse
    {
        $locale ??= $this->locales->default()->code;
        abort_unless($this->locales->isActive($locale), 404);
        app()->setLocale($locale);

        $root = $this->urls->path('', $locale);
        $search = $pages->path('search', $locale);
        $cart = $pages->path('cart', $locale);
        $shortcuts = [
            ['name' => __('store.pwa.search'), 'url' => $search],
            ['name' => __('store.pwa.cart'), 'url' => $cart],
        ];
        $category = $menu->categories(1)[0] ?? null;

        if ($category !== null) {
            array_splice($shortcuts, 1, 0, [['name' => __('store.pwa.categories'), 'url' => $category['url']]]);
        }

        // A shortcut must stay inside the scope (a chat link of another site is dropped by the browser) and carries the app icon.
        $iconEntries = $icons->entries();
        $shortcutIcon = array_first(array_filter($iconEntries, static fn (array $entry): bool => ! isset($entry['purpose']))) ?? null;
        $shortcuts = $shortcutIcon === null ? $shortcuts : array_map(static fn (array $shortcut): array => $shortcut + ['icons' => [$shortcutIcon]], $shortcuts);
        $screenshots = $shots->entries();

        return response()->json([
            'id' => '/', 'name' => $this->general->brand_name, 'short_name' => $this->general->app_short_name ?: $this->general->brand_name, 'lang' => $locale, 'dir' => \Locale::isRightToLeft($locale) ? 'rtl' : 'ltr',
            'prefer_related_applications' => false,
            'categories' => config()->array('pwa.categories'),
            // A second tap on the icon or a shortcut moves the open window instead of piling up another one.
            'launch_handler' => ['client_mode' => ['navigate-existing', 'auto']],
            'description' => (string) app(SeoMetaResolver::class)->defaultDescription($locale, $this->general->brand_name),
            'start_url' => $root, 'scope' => $root, 'display' => 'standalone',
            'background_color' => config()->string('store.background_color'), 'theme_color' => app(BrandColour::class)->primary(),
            'icons' => $iconEntries, 'shortcuts' => $shortcuts,
        ] + ($screenshots === [] ? [] : ['screenshots' => $screenshots]), 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600', 'X-Robots-Tag' => 'noindex']);
    }

    /**
     * The browser re-checks the worker on every navigation (`no-cache`); an unchanged file answers 304 without a body (PWA-33).
     */
    public function worker(Request $request): Response
    {
        $path = config()->string('pwa.worker_source');
        abort_unless(is_file($path), 404);

        $response = response('', 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
            'X-Robots-Tag' => 'noindex',
        ]);
        // A worker cannot read the page, so what it must know is written into its placeholders here (RD-M5-011).
        $values = [
            '__OFFLINE_PATH__' => config()->string('pwa.offline_path'),
            '__BUILD_ID__' => (string) DeployStamp::current(),
            '__IMAGE_CACHE_MAX_ENTRIES__' => (string) config()->integer('pwa.image_cache_max_entries'),
        ];
        $response->setEtag(md5(md5_file($path).'|'.implode('|', $values)));

        // The body is read only when the browser needs it; a 304 never touches the file contents.
        if (! $response->isNotModified($request)) {
            $response->setContent(strtr((string) file_get_contents($path), $values));
        }

        return $response;
    }

    public function offline(?string $locale = null): View
    {
        // The page must open while the database is down (error-empty-states.md §2), so the configured languages stand in then.
        $default = config()->string('store_pages.default_locale');
        $locale ??= (string) rescue(fn (): string => $this->locales->default()->code, $default, false);
        abort_unless(in_array($locale, $this->offlineLanguages($default), true), 404);
        app()->setLocale($locale);

        return view('store.offline');
    }

    /**
     * The active languages; no answer at all (no database) and an empty language table both mean the configured ones.
     *
     * @return array<array-key, mixed>
     */
    private function offlineLanguages(string $default): array
    {
        try {
            $active = $this->locales->codes();
        } catch (Throwable) {
            $active = [];
        }

        return $active !== [] ? $active : [$default, ...config()->array('store_pages.prefixed_locales')];
    }
}
