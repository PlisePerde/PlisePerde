<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Locale;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\Locales;
use Illuminate\Routing\Router;

/**
 * Names that content slugs may never take (URL-23, YON-16). Built from live sources: every language code in the languages table, the
 * current and former admin paths, route prefixes, technical segments and file names, and the system page names the page
 * configurations define. The names of the CMS content pages are the one exception: a CMS page may take them.
 */
final readonly class ReservedNames
{
    public function __construct(
        private Locales $locales,
        private AdminPath $adminPath,
        private Router $router,
        private RequestMemo $memo,
        private FormerAdminPaths $formerAdminPaths,
    ) {}

    /**
     * @return list<string>
     */
    public function all(): array
    {
        // The route table is walked once per request: an admin form that checks many slugs asks for this list for each one.
        return $this->memo->remember('reserved-names:'.count($this->router->getRoutes()->getRoutes()).':'.$this->adminPath->current(), $this->build(...));
    }

    /**
     * @return list<string>
     */
    private function build(): array
    {
        /** @var list<string> $technical */
        $technical = config('urls.technical_segments');
        /** @var list<string> $filenames */
        $filenames = config('urls.technical_filenames');
        /** @var list<string> $always */
        $always = config('urls.always_reserved');
        /** @var list<string> $systemPages */
        $systemPages = config('urls.system_pages');

        $names = [
            ...$this->languageCodes(),
            $this->adminPath->current(),
            ...$this->formerAdminPaths->all(),
            ...$always,
            ...$systemPages,
            ...$this->contentPageSlugs(),
            ...$this->tokenPageSlugs(),
            ...$this->derivedPageSlugs(),
            ...$technical,
            ...$filenames,
            ...$this->routePrefixes(),
        ];

        return array_values(array_unique($names));
    }

    public function isReserved(string $slug): bool
    {
        return in_array($slug, $this->all(), true);
    }

    /**
     * The same question for a CMS page, which alone may carry the content page names (/hakkimizda/, /sss/ …).
     */
    public function isReservedForPage(string $slug): bool
    {
        return $this->isReserved($slug) && ! in_array($slug, $this->contentPageSlugs(), true);
    }

    /**
     * @return list<string>
     */
    private function contentPageSlugs(): array
    {
        return array_values(array_map(strval(...), config()->array('urls.content_pages')));
    }

    /**
     * Every code of the languages table, switched off ones included: a language that is activated later must find its address free.
     *
     * @return list<string>
     */
    private function languageCodes(): array
    {
        $all = rescue(static fn (): array => Locale::query()->pluck('code')->all(), [], false);

        return array_values(array_unique([...$this->locales->codes(), ...array_map(strval(...), $all)]));
    }

    /**
     * @return list<string>
     */
    private function routePrefixes(): array
    {
        $prefixes = [];

        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            $first = explode('/', trim($route->uri(), '/'))[0];

            if ($first !== '' && ! str_starts_with($first, '{')) {
                $prefixes[] = $first;
            }
        }

        return $prefixes;
    }

    /**
     * The slugs the page configurations already define, in every language: storefront pages (config/store_pages.php) with their former
     * names, legal pages with their former names (config/legal.php), the customer panel pages, newsletter confirmation and personal data
     * download links. `urls.system_pages` only lists what none of those define.
     *
     * @return list<string>
     */
    private function derivedPageSlugs(): array
    {
        $slugs = array_values(config()->array('urls.customer_panel'));

        foreach (config()->array('urls.panel_pages') as $names) {
            array_push($slugs, ...array_values($names));
        }

        array_push($slugs, ...array_values(config()->array('newsletter.confirm_slugs')), ...array_values(config()->array('privacy.download_slugs')));

        foreach (config()->array('store_pages.former_slugs') as $former) {
            array_push($slugs, ...array_keys($former));
        }

        foreach (config()->array('store_pages.pages') as $page) {
            array_push($slugs, ...array_values($page['slugs']));
        }

        foreach (config()->array('legal.pages') as $names) {
            array_push($slugs, ...array_values($names));
        }

        foreach (config()->array('legal.former_slugs') as $former) {
            array_push($slugs, ...array_keys($former));
        }

        return $slugs;
    }

    /**
     * Every slug of the mailed token pages (config/token_pages.php), in every language.
     *
     * @return list<string>
     */
    private function tokenPageSlugs(): array
    {
        $slugs = [];

        foreach (config()->array('token_pages') as $page) {
            array_push($slugs, ...array_values($page['slugs']));
        }

        return $slugs;
    }
}
