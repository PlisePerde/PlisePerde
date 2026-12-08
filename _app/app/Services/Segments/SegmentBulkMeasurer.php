<?php

declare(strict_types=1);

namespace App\Services\Segments;

use App\Enums\OrderStatus;
use App\Services\Regions\BaseCurrency;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The set form of the segment metrics: one grouped query per rule answers for every customer at once, instead of one to three queries
 * per customer and rule. It measures exactly what {@see SegmentEvaluator} measures for one member (same counted orders, window, currency
 * and "latest decision wins" consent), so a rebuild and a live check never disagree; SegmentBulkParityTest holds the two together.
 */
final readonly class SegmentBulkMeasurer
{
    public function __construct(private BaseCurrency $baseCurrency) {}

    /**
     * What a customer with no matching rows measures: no orders, no spend, never a buyer, no consent, group 0. A customer who never
     * ordered has no "days since the last order" at all (null), so a rule on it is never met.
     */
    public function defaultFor(stdClass $rule): ?int
    {
        return match ($rule->metric) {
            'first_order' => 1,
            'order_count', 'total_spent_minor', 'customer_group', 'has_consent' => 0,
            default => null,
        };
    }

    /**
     * @return array<int, int> user id => measured value, only for customers the query has a row for; null when the metric is unknown
     */
    public function measure(stdClass $rule): ?array
    {
        return match ($rule->metric) {
            'first_order' => $this->buyers(),
            'order_count' => $this->grouped($this->windowed($this->orders(), $rule), sum: false),
            'total_spent_minor' => $this->grouped($this->windowed($this->orders(), $rule)->where('currency_code', $rule->currency_code ?? $this->baseCurrency->code()), sum: true),
            'last_order_days_ago' => $this->daysSinceLastOrder(),
            'customer_group' => $this->customerGroups(),
            'has_consent' => $this->consenting(),
            default => null,
        };
    }

    private function orders(): Builder
    {
        return DB::table('orders')->whereNotNull('user_id')->whereIn('status', OrderStatus::soldValues());
    }

    private function windowed(Builder $orders, stdClass $rule): Builder
    {
        return $rule->window_days === null ? $orders : $orders->where('placed_at', '>=', now()->subDays((int) $rule->window_days));
    }

    /**
     * @return array<int, int>
     */
    private function grouped(Builder $orders, bool $sum): array
    {
        $measured = [];

        $grouped = $orders->groupBy('user_id')->select('user_id');
        $sum ? $grouped->selectRaw('SUM(total_minor) as measured') : $grouped->selectRaw('COUNT(*) as measured');

        foreach ($grouped->get() as $row) {
            $measured[(int) $row->user_id] = (int) $row->measured;
        }

        return $measured;
    }

    /**
     * Customers with at least one counted order measure 0 on "first order" (they are not new), whatever the date.
     *
     * @return array<int, int>
     */
    private function buyers(): array
    {
        $measured = [];

        foreach ($this->orders()->distinct()->pluck('user_id') as $userId) {
            $measured[(int) $userId] = 0;
        }

        return $measured;
    }

    /**
     * @return array<int, int>
     */
    private function daysSinceLastOrder(): array
    {
        $measured = [];

        foreach ($this->orders()->groupBy('user_id')->select('user_id', DB::raw('MAX(placed_at) as last_placed_at'))->get() as $row) {
            if ($row->last_placed_at !== null) {
                $measured[(int) $row->user_id] = (int) now()->diffInDays((string) $row->last_placed_at, true);
            }
        }

        return $measured;
    }

    /**
     * @return array<int, int>
     */
    private function customerGroups(): array
    {
        $measured = [];

        foreach (DB::table('users')->whereNotNull('customer_group_id')->get(['id', 'customer_group_id']) as $row) {
            $measured[(int) $row->id] = (int) $row->customer_group_id;
        }

        return $measured;
    }

    /**
     * Members whose newest marketing e-mail decision is "granted": the row of a member that no newer row of the same member follows.
     *
     * @return array<int, int>
     */
    private function consenting(): array
    {
        $measured = [];

        $granted = DB::table('consents as latest')
            ->whereNotNull('latest.user_id')
            ->where('latest.channel', 'email')
            ->where('latest.purpose', 'marketing')
            ->where('latest.action', 'granted')
            ->whereNotExists(static function (Builder $newer): void {
                $newer->select(DB::raw('1'))->from('consents as newer')
                    ->whereColumn('newer.user_id', 'latest.user_id')
                    ->where('newer.channel', 'email')
                    ->where('newer.purpose', 'marketing')
                    ->where(static function (Builder $later): void {
                        $later->whereColumn('newer.occurred_at', '>', 'latest.occurred_at')
                            ->orWhere(static function (Builder $tie): void {
                                $tie->whereColumn('newer.occurred_at', 'latest.occurred_at')->whereColumn('newer.id', '>', 'latest.id');
                            });
                    });
            })
            ->distinct()
            ->pluck('latest.user_id');

        foreach ($granted as $userId) {
            $measured[(int) $userId] = 1;
        }

        return $measured;
    }
}
