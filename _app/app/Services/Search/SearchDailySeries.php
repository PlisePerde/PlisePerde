<?php

declare(strict_types=1);

namespace App\Services\Search;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Searches and unanswered searches of one language per shop day (`searched_on`), every day of the range listed, for the report charts.
 */
final readonly class SearchDailySeries
{
    /**
     * @return array<string, array{total: int, empty: int}> keyed by `Y-m-d`, oldest first
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, string $locale): array
    {
        $rows = DB::table('search_queries')->where('locale', $locale)
            ->whereBetween('searched_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('searched_on as day, count(*) as total, sum(case when result_count = 0 then 1 else 0 end) as empty_total')
            ->groupBy('searched_on')->get()->keyBy(static fn (object $row): string => (string) $row->day);

        $series = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $series[$day->toDateString()] = ['total' => (int) ($row->total ?? 0), 'empty' => (int) ($row->empty_total ?? 0)];
        }

        return $series;
    }
}
