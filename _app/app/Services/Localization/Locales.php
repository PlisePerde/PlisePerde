<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Models\Locale;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Cache\RequestMemo;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Reads the language list from the locales table (CEV-02): no language code is hard-coded in application code.
 */
final readonly class Locales
{
    private const int TTL_SECONDS = 3600;

    public function __construct(private CacheVersions $versions) {}

    /**
     * @return Collection<int, Locale> active languages ordered by sort_order
     */
    public function active(): Collection
    {
        // Asked dozens of times while one page is built: read and built into models once per request (RequestMemo; a write empties it).
        $version = $this->versions->current(CacheVersions::LOCALES);
        $locales = app(RequestMemo::class)->remember('locales:v'.$version.':active', function () use ($version): array {
            // Plain arrays: the cache must never hold model objects (cache.serializable_classes). An empty list is never stored: a
            // request that lands while a database is being imported would otherwise keep the whole site without languages for an hour.
            $cache = app(FailSoftCache::class);
            $key = 'locales:v'.$version.':active';
            /** @var list<array<string, mixed>>|null $rows */
            $rows = $cache->get($key);

            if (! is_array($rows) || $rows === []) {
                $rows = Locale::query()->where('is_active', true)->orderBy('sort_order')->get()->toArray();

                if ($rows !== []) {
                    $cache->put($key, $rows, self::TTL_SECONDS);
                }
            }

            return Locale::hydrate($rows)->all();
        });

        return new Collection($locales);
    }

    /**
     * The languages an editor writes in: every active language, or only the main one for content that exists in the main
     * language alone (the service regions: another country or city would be a doorway page).
     *
     * @return Collection<int, Locale>
     */
    public function forEditing(bool $mainOnly): Collection
    {
        return $mainOnly ? new Collection([$this->default()]) : $this->active();
    }

    public function default(): Locale
    {
        $default = $this->active()->firstWhere('is_default', true);

        if (! $default instanceof Locale) {
            throw new LogicException('No active default locale exists; seed the locales table.');
        }

        return $default;
    }

    /**
     * The name of the shop's main language as a visitor reading `$displayIn` expects to see it ("Turkish" on an English page).
     */
    public function defaultLanguageName(string $displayIn): string
    {
        return (string) \Locale::getDisplayLanguage($this->default()->code, $displayIn);
    }

    /**
     * @return list<string>
     */
    public function codes(): array
    {
        return array_values($this->active()->map(static fn (Locale $locale): string => $locale->code)->all());
    }

    /**
     * @return array<string, string> code => language name, for labels and pickers that must not show a raw code
     */
    public function names(): array
    {
        return $this->active()->pluck('name', 'code')->all();
    }

    public function isActive(string $code): bool
    {
        return in_array($code, $this->codes(), true);
    }
}
