<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Reads a written link as a path of this shop and says whether it opens (BL-02, BL-03).
 */
final class InternalLinkCheck
{
    private const string CONTENT_ROUTE = 'content';

    private const string CONTENT_PATTERN = '#^/(?:([a-z]{2})/)?([a-z0-9]+(?:-[a-z0-9]+)*)/$#';

    private const string WWW = 'www.';

    /** @var array<string, bool> */
    private array $known = [];

    public function __construct(private readonly Router $router, private readonly Locales $locales, private readonly LiveAddresses $live, private readonly GeneralSettings $general) {}

    /**
     * The path of a link to this shop, without query and fragment; null for another site or something that is not a page address.
     */
    public function pathOf(string $link): ?string
    {
        if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
            $host = (string) parse_url($link, PHP_URL_HOST);

            if ($this->withoutWww($host) !== $this->withoutWww((string) parse_url($this->general->site_url, PHP_URL_HOST))) {
                return null;
            }

            $link = (string) (parse_url($link, PHP_URL_PATH) ?: '/');
        }

        return str_starts_with($link, '/') && ! str_starts_with($link, '//') ? substr($link, 0, strcspn($link, '?#')) : null;
    }

    /**
     * Whether a visitor gets a page: a registered route other than the content fallback, or an address of published content or
     * of a system page. File addresses are not judged.
     */
    public function opens(string $path): bool
    {
        return $this->known[$path] ??= $this->check($path);
    }

    private function check(string $path): bool
    {
        if ($path === '/' || str_contains(basename($path), '.')) {
            return true;
        }

        try {
            $route = $this->router->getRoutes()->match(Request::create($path));
        } catch (HttpException) {
            return false;
        }

        if ($route->getName() !== self::CONTENT_ROUTE) {
            return true;
        }

        if (preg_match(self::CONTENT_PATTERN, $path, $match) !== 1) {
            return false;
        }

        $locale = $match[1] === '' ? $this->locales->default()->code : $match[1];
        $slug = Slug::query()->where('locale', $locale)->where('slug', $match[2])->first();

        return $slug instanceof Slug && ($slug->getAttribute('route_key') !== null || $slug->getAttribute('short_link_target') !== null || $this->live->isContent($path));
    }

    private function withoutWww(string $host): string
    {
        $host = TrailingSlashPolicy::lowercase($host);

        return str_starts_with($host, self::WWW) ? substr($host, strlen(self::WWW)) : $host;
    }
}
