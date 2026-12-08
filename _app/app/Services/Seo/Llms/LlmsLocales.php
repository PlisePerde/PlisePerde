<?php

declare(strict_types=1);

namespace App\Services\Seo\Llms;

use App\Models\Locale;
use App\Services\Localization\Locales;
use App\Services\Seo\SeoMetaResolver;
use Illuminate\Support\Collection;

/**
 * The languages the llms files list, in their one order: the default language first, then `sort_order`; a language that is not
 * indexable is not listed (AI-12, AI-14).
 */
final class LlmsLocales
{
    /**
     * @return Collection<int, Locale>
     */
    public static function ordered(Locales $locales, SeoMetaResolver $resolver): Collection
    {
        return $locales->active()
            ->filter(static fn (Locale $locale): bool => $resolver->isIndexableLocale($locale->code))
            ->sortBy([static fn (Locale $a, Locale $b): int => [$b->is_default, $a->sort_order] <=> [$a->is_default, $b->sort_order]])
            ->values();
    }
}
