<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Localization\TurkishText;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Writes one row per visitor, query and day for the analytics report (SCN-07). Only the query is kept, folded and as typed in
 * lower case, the session is a
 * keyed hash, no user id or address is stored (ARA-52), and a failing write never breaks the results page.
 */
final readonly class SearchLog
{
    private const int MAX_CHARS = 200;

    public function __construct(private TurkishText $text, private GeneralSettings $general, private SearchQuery $queries) {}

    public function record(string $query, string $locale, int $resultCount, string $sessionId): void
    {
        $folded = mb_substr($this->text->fold($this->queries->limited($query), $locale), 0, self::MAX_CHARS);

        if ($folded === '') {
            return;
        }

        $session = hash_hmac('sha256', $sessionId, config()->string('app.key'));

        try {
            // Once per visitor, language and query on each day of the shop's calendar (ARA-51). `uq_search_queries_session`
            // makes a second write of the same day a no-op, also when two requests race.
            $today = CarbonImmutable::now($this->general->timezone)->toDateString();
            // The typed spelling, in lower case, is what the popular list shows (ARA-62); it holds no more than the folded one.
            $typed = mb_substr($this->text->lower($this->queries->limited($query), $locale), 0, self::MAX_CHARS);
            DB::table('search_queries')->insertOrIgnore(['locale' => $locale, 'query_folded' => $folded, 'query_text' => $typed, 'result_count' => $resultCount, 'session_key_hash' => $session, 'searched_on' => $today, 'searched_at' => now()]);
        } catch (Throwable $exception) {
            // The log is a convenience: the visitor still gets the results, and the failure is reported.
            report($exception);
        }
    }

    /**
     * Removes rows older than the retention period.
     *
     * @return int rows deleted
     */
    public function prune(int $months): int
    {
        return DB::table('search_queries')->where('searched_at', '<', now()->subMonths($months))->delete();
    }

    /**
     * Removes the extra rows of a search one session stored twice, keeping the oldest. The rows are anonymous counters, so a copy
     * carries no information of its own.
     *
     * @return int rows deleted
     */
    public function removeDuplicates(): int
    {
        // Runs before the migration that adds `searched_on`, so the day is read from the timestamp.
        $keep = DB::table('search_queries')->selectRaw('min(id) as id')->selectRaw('date(searched_at) as searched_day')->groupBy('session_key_hash', 'locale', 'query_folded', 'searched_day');

        return DB::table('search_queries')->whereNotIn('id', static fn (Builder $query) => $query->select('id')->fromSub($keep, 'kept'))->delete();
    }

    /**
     * The most searched and the unanswered queries of a language. A range is whole days of the shop's clock, both end days
     * included, not of UTC: a search at 01:00 Istanbul time belongs to that Istanbul day.
     *
     * @return array{popular: list<array{query: string, searches: int}>, empty: list<array{query: string, searches: int}>}
     */
    public function report(CarbonImmutable $from, CarbonImmutable $to, string $locale, ?int $limit = null): array
    {
        $limit ??= config()->integer('search.analytics_row_limit');
        $start = $from->shiftTimezone($this->general->timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($this->general->timezone)->endOfDay()->utc();
        $base = fn () => DB::table('search_queries')->where('locale', $locale)->whereBetween('searched_at', [$start, $end])->selectRaw('query_folded, count(*) as searches')->groupBy('query_folded')->orderByDesc('searches')->orderBy('query_folded')->limit($limit);
        $rows = static function (Builder $query): array {
            $list = [];

            foreach ($query->get() as $row) {
                $data = (array) $row;
                $list[] = ['query' => (string) ($data['query_folded'] ?? ''), 'searches' => (int) ($data['searches'] ?? 0)];
            }

            return $list;
        };

        return ['popular' => $rows($base()), 'empty' => $rows($base()->where('result_count', 0))];
    }
}
