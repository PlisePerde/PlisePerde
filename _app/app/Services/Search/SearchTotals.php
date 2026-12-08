<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * All searches and those that found nothing, in a period and in the period of the same length before it (BZ-01). One row
 * stands for one visitor, query and shop day.
 */
final readonly class SearchTotals
{
    private const int BASIS_POINTS = 10000;

    public function __construct(private GeneralSettings $general) {}

    /**
     * @return array{total: int, empty: int, empty_bp: int|null, previous_total: int, previous_empty: int}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, string $locale): array
    {
        $start = $from->shiftTimezone($this->general->timezone)->startOfDay();
        $end = $to->shiftTimezone($this->general->timezone)->endOfDay();
        $days = (int) $start->diffInDays($end->startOfDay()) + 1;
        [$total, $empty] = $this->count($start, $end, $locale);
        [$previousTotal, $previousEmpty] = $this->count($start->subDays($days), $end->subDays($days), $locale);

        return ['total' => $total, 'empty' => $empty, 'empty_bp' => $total === 0 ? null : intdiv($empty * self::BASIS_POINTS * 2 + $total, 2 * $total), 'previous_total' => $previousTotal, 'previous_empty' => $previousEmpty];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function count(CarbonImmutable $start, CarbonImmutable $end, string $locale): array
    {
        $rows = static fn () => DB::table('search_queries')->where('locale', $locale)->whereBetween('searched_at', [$start->utc(), $end->utc()]);

        return [$rows()->count(), $rows()->where('result_count', 0)->count()];
    }
}
