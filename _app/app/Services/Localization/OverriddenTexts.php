<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The replaced storefront texts of a language, cached until one of them changes. While the table cannot be read (an
 * installation before its migration, a database outage) the language files stand alone, so error pages still draw.
 */
final class OverriddenTexts
{
    private const string PREFIX = 'text-overrides:';

    /** @var array<string, array<string, string>> */
    private array $loaded = [];

    public function __construct(private readonly Repository $cache) {}

    /**
     * @return array<string, string> "group.key.path" => replacement
     */
    public function of(string $locale): array
    {
        if (isset($this->loaded[$locale])) {
            return $this->loaded[$locale];
        }

        try {
            /** @var array<string, string> $texts */
            $texts = $this->cache->rememberForever(self::PREFIX.$locale, static fn (): array => DB::table('text_overrides')->where('locale', $locale)->pluck('value', 'text_key')->all());
        } catch (Throwable) {
            return [];
        }

        return $this->loaded[$locale] = $texts;
    }

    public function forget(string $locale): void
    {
        unset($this->loaded[$locale]);
        $this->cache->forget(self::PREFIX.$locale);
        app('translator')->setLoaded([]);
    }
}
