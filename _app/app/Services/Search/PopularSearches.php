<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\Services\Localization\TurkishText;
use App\Settings\SearchSettings;
use Illuminate\Support\Facades\DB;

/**
 * The popular searches offered while the search box is empty (SCN-12): first the terms the panel pinned for the language, then
 * the most searched ones of the last 30 days. A term is shown the way visitors typed it, never one the panel hid, never one
 * that finds nothing today and never one that looks like contact data (ARA-62). The list is kept for
 * `search.popular_cache_seconds`.
 */
final readonly class PopularSearches
{
    private const int WINDOW_DAYS = 30;

    /** An e-mail address, or a run of digits as long as a phone, order or identity number. */
    private const string CONTACT_PATTERN = '/@|(?:\d[\s().\-]*){7,}/';

    public function __construct(private SearchSettings $settings, private TurkishText $text, private ProductSearch $products, private ContentSearch $content, private CacheVersions $versions) {}

    /**
     * @return list<string>
     */
    public function for(string $locale, int $limit): array
    {
        $ttl = max(0, $this->settings->popular_cache_seconds);
        $pinned = $this->terms($this->settings->popular_pinned, $locale);
        $hidden = array_keys($this->terms($this->settings->popular_hidden, $locale));
        $build = fn (): array => $this->build($locale, max(0, $limit), $pinned, $hidden);
        // Resetting the search records bumps the version, so the lists built from the old records are never read again.
        $key = 'search.popular.'.$this->versions->current(CacheVersions::SEARCH_POPULAR).'.'.$locale.'.'.$limit.'.'.hash('xxh128', (string) json_encode([$pinned, $hidden]));

        /** @var list<string> $list */
        $list = $ttl === 0 ? $build() : app(FailSoftCache::class)->remember($key, $ttl, $build);

        return $list;
    }

    /**
     * @param  array<string, string>  $pinned  folded => as written in the panel
     * @param  list<string>  $hidden  folded
     * @return list<string>
     */
    private function build(string $locale, int $limit, array $pinned, array $hidden): array
    {
        $list = array_diff_key($pinned, array_flip($hidden));
        $candidates = DB::table('search_queries')->where('locale', $locale)->where('result_count', '>', 0)->where('searched_at', '>=', now()->subDays(self::WINDOW_DAYS))
            ->whereNotIn('query_folded', [...$hidden, ...array_keys($list)])
            ->selectRaw('query_folded, count(*) as searches')->groupBy('query_folded')->orderByDesc('searches')->orderBy('query_folded')
            ->limit($limit * max(1, config()->integer('search.popular_candidate_factor')))->pluck('query_folded')->map(strval(...))->all();
        $typed = $this->typed($locale, array_values($candidates));

        foreach ($candidates as $folded) {
            if (count($list) >= $limit) {
                break;
            }

            $shown = $typed[$folded] ?? $folded;

            if (preg_match(self::CONTACT_PATTERN, $shown) !== 1 && $this->findsSomething($shown, $locale)) {
                $list[$folded] = $shown;
            }
        }

        return array_slice(array_values($list), 0, $limit);
    }

    /**
     * @param  list<string>  $folded
     * @return array<string, string> folded query => the spelling most visitors typed
     */
    private function typed(string $locale, array $folded): array
    {
        $typed = [];
        $rows = DB::table('search_queries')->where('locale', $locale)->whereIn('query_folded', $folded)->whereNotNull('query_text')
            ->selectRaw('query_folded, query_text, count(*) as searches')->groupBy('query_folded', 'query_text')->orderByDesc('searches')->orderBy('query_text')->get();

        foreach ($rows as $row) {
            $typed[(string) $row->query_folded] ??= (string) $row->query_text;
        }

        return $typed;
    }

    private function findsSomething(string $query, string $locale): bool
    {
        return $this->content->find($query, $locale) !== [] || $this->products->find($query, $locale, 1) !== [];
    }

    /**
     * The panel's term list of a language: one term per line or separated by commas.
     *
     * @param  array<array-key, mixed>  $setting  locale => text
     * @return array<string, string> folded => as written
     */
    private function terms(array $setting, string $locale): array
    {
        $terms = [];

        foreach (preg_split('/[\r\n,]+/u', (string) ($setting[$locale] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $term) {
            $folded = $this->text->fold($term, $locale);

            if ($folded !== '') {
                $terms[$folded] ??= trim($term);
            }
        }

        return $terms;
    }
}
