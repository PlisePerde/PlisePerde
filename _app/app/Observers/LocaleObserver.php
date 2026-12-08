<?php

declare(strict_types=1);

namespace App\Observers;

use App\Exceptions\Routing\LocaleCodeTakenException;
use App\Models\Locale;
use App\Models\Slug;
use App\Services\Cache\CacheVersions;
use App\Services\Routing\SlugConflicts;
use Illuminate\Database\Eloquent\Builder;

/**
 * A language change affects every cached page, the sitemap and hreflang output.
 */
final readonly class LocaleObserver
{
    private const array AFFECTED_CACHES = [CacheVersions::LOCALES, CacheVersions::PAGE, CacheVersions::SITEMAP, CacheVersions::MENU];

    public function __construct(private CacheVersions $versions, private SlugConflicts $conflicts) {}

    /**
     * A language is switched on only when no content address equals its code (url-rules.md §5.2, routing.md "Sınır Durumları").
     *
     * @throws LocaleCodeTakenException
     */
    public function saving(Locale $locale): void
    {
        if (! $locale->is_active || ($locale->exists && ! $locale->isDirty(['is_active', 'code']))) {
            return;
        }

        $holders = Slug::query()
            ->where('slug', $locale->code)
            ->where(static fn (Builder $query) => $query->whereNotNull('product_id')->orWhereNotNull('category_id')->orWhereNotNull('page_id')->orWhereNotNull('post_id')->orWhereNotNull('short_link_target'))
            ->get()
            ->map(function (Slug $slug): string {
                [$type, $name] = $this->conflicts->identify($slug, $slug->locale);

                return $slug->locale.' '.$type.': '.$name;
            });

        if ($holders->isNotEmpty()) {
            throw new LocaleCodeTakenException($locale->code, array_values($holders->all()));
        }
    }

    public function saved(): void
    {
        $this->bump();
    }

    public function deleted(): void
    {
        $this->bump();
    }

    private function bump(): void
    {
        foreach (self::AFFECTED_CACHES as $cache) {
            $this->versions->bump($cache);
        }
    }
}
