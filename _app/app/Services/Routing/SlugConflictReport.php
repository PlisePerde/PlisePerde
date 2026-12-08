<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Support\Facades\DB;

/**
 * Finds the stored content slugs that clash with a name the router claims: a language code that becomes a `/xx/` prefix when a
 * language is added, and every other reserved name (URL-23). Rows of the system pages themselves (`is_reserved`) are not clashes.
 */
final readonly class SlugConflictReport
{
    public function __construct(private ReservedNames $reserved) {}

    /**
     * @param  string|null  $newLocale  a language code about to be added; its prefix is checked as well as the reserved names
     * @return list<array{slug: string, locale: string, reason: string}> sorted by slug, then language
     */
    public function find(?string $newLocale = null): array
    {
        $names = $this->reserved->all();
        $reasons = array_fill_keys($names, 'reserved');

        if ($newLocale !== null && $newLocale !== '') {
            $reasons[$newLocale] = 'language_prefix';
        }

        $clashes = [];

        foreach (DB::table('slugs')->where('is_reserved', false)->whereIn('slug', array_keys($reasons))->orderBy('slug')->orderBy('locale')->get(['slug', 'locale']) as $row) {
            $clashes[] = ['slug' => (string) $row->slug, 'locale' => (string) $row->locale, 'reason' => $reasons[(string) $row->slug]];
        }

        return $clashes;
    }
}
