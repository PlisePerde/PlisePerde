<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Slug;
use App\Services\Localization\Locales;

/**
 * Admin paths the shop used before (URL-25, Q-26). Each is kept as a reserved row of the central slug table, one per language, so
 * no content can ever answer where the panel used to be; the address itself stays a plain 404.
 */
final readonly class FormerAdminPaths
{
    public const string ROUTE_KEY = 'former_admin_path';

    public function __construct(private Locales $locales) {}

    public function remember(string $path): void
    {
        if ($path === '' || in_array($path, config()->array('urls.always_reserved'), true)) {
            return;
        }

        foreach ($this->locales->codes() as $locale) {
            Slug::query()->firstOrCreate(
                ['locale' => $locale, 'slug' => $path],
                ['route_key' => self::ROUTE_KEY, 'is_reserved' => true],
            );
        }
    }

    /**
     * @return list<string>
     */
    public function all(): array
    {
        // The reserved list is asked while the application boots on an empty database, where the table does not exist yet.
        $paths = rescue(static fn (): array => Slug::query()->where('route_key', self::ROUTE_KEY)->distinct()->pluck('slug')->all(), [], false);

        return array_values(array_map(strval(...), $paths));
    }

    public function contains(string $path): bool
    {
        return in_array($path, $this->all(), true);
    }
}
