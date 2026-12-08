<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What stands behind a campaign figure: the uses per code and batch, and the orders of the same period without any
 * discount to read the campaign ones against (CE-02, CE-03). A comparison is not proof of what a campaign caused.
 */
final readonly class CampaignDetail
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @return list<stdClass> code_key, batch_key, uses, discount_minor
     */
    public function byCode(int $promotionId, string $currency, CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);

        return array_values(DB::table('promotion_redemptions as r')->join('orders as o', 'o.id', '=', 'r.order_id')->leftJoin('promotion_codes as c', 'c.id', '=', 'r.promotion_code_id')
            ->where('r.promotion_id', $promotionId)->where('o.currency_code', $currency)->whereIn('o.status', OrderStatus::soldValues())->where('r.created_at', '>=', $start)->where('r.created_at', '<=', $end)
            ->groupBy('c.code_key', 'c.batch_key')->selectRaw('c.code_key, c.batch_key, count(*) as uses, sum(r.discount_minor) as discount_minor')->orderByDesc('uses')->orderBy('c.code_key')->get()->all());
    }

    /**
     * @return array<string, array{with: array{count: int, total_minor: int}, without: array{count: int, total_minor: int}}> per currency
     */
    public function comparison(CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $result = [];

        foreach (['with' => true, 'without' => false] as $side => $used) {
            $exists = static fn (Builder $uses) => $uses->selectRaw('1')->from('promotion_redemptions as r')->whereColumn('r.order_id', 'orders.id');
            $rows = DB::table('orders')->whereIn('status', OrderStatus::soldValues())->whereBetween('created_at', [$start, $end])
                ->when($used, static fn ($query) => $query->whereExists($exists), static fn ($query) => $query->whereNotExists($exists))
                ->groupBy('currency_code')->selectRaw('currency_code, count(*) as orders_count, sum(total_minor) as total_minor')->get();

            foreach ($rows as $row) {
                $result[(string) $row->currency_code] ??= ['with' => ['count' => 0, 'total_minor' => 0], 'without' => ['count' => 0, 'total_minor' => 0]];
                $result[(string) $row->currency_code][$side] = ['count' => (int) $row->orders_count, 'total_minor' => (int) $row->total_minor];
            }
        }

        ksort($result);

        return $result;
    }

    /**
     * The average basket of one side, rounded half up.
     *
     * @param  array{count: int, total_minor: int}  $side
     */
    public function average(array $side): int
    {
        return $side['count'] === 0 ? 0 : intdiv($side['total_minor'] * 2 + $side['count'], 2 * $side['count']);
    }

    /**
     * @return list<string> numbers of the sold orders of the period that used any discount
     */
    public function discountedOrderNumbers(CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);

        return array_values(DB::table('orders')->whereIn('status', OrderStatus::soldValues())->whereBetween('created_at', [$start, $end])
            ->whereExists(static fn (Builder $uses) => $uses->selectRaw('1')->from('promotion_redemptions as r')->whereColumn('r.order_id', 'orders.id'))
            ->pluck('order_number')->map(static fn (mixed $number): string => (string) $number)->all());
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function bounds(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;

        return [$from->shiftTimezone($timezone)->startOfDay()->utc(), $to->shiftTimezone($timezone)->endOfDay()->utc()];
    }
}
