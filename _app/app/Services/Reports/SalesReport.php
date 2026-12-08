<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Enums\SalesDateBasis;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures of a date range (`sales-report`). Only orders that were really placed count: pending payments and
 * cancelled orders are listed apart so the totals stay honest. Days follow the business time zone, amounts stay in the
 * order currency and are never added across currencies (ADR-0009). A free order (a fabric sample, a warranty part: total 0) is
 * no sale: it stays in the status counts but never enters the sales count, the average basket, the discount or the tax figures.
 */
final readonly class SalesReport
{
    /**
     * The one expression that tells a paid order from a free one, used in the select and the group by alike so MySQL's ONLY_FULL_GROUP_BY
     * sees the same text on both sides. A free order (a sample) counts as an order but adds nothing to the sold, tax or discount sums.
     */
    private const string IS_PAID = 'case when total_minor > 0 then 1 else 0 end';

    public function __construct(private GeneralSettings $general) {}

    /**
     * @param  bool  $withRefunds  the dashboard shows gross sales only, so it skips the refund read (`refund_minor` stays 0)
     * @return array{
     *     currencies: array<string, array{count: int, total_minor: int, tax_minor: int, discount_minor: int, shipping_minor: int, average_minor: int, refund_minor: int, net_minor: int, daily: array<string, array{count: int, total_minor: int}>}>,
     *     by_status: array<string, int>
     * }
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to, bool $withRefunds = true, SalesDateBasis $basis = SalesDateBasis::OrderDate): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();
        $currencies = [];
        $byStatus = [];

        // The database adds up; PHP only gets one row per UTC hour, status and currency, so memory and time follow the length of
        // the range and not the number of orders. The hour is cut with substr(), which MySQL and SQLite read the same way; the
        // shop's day is then decided in PHP (the shop's clock has whole-hour offsets, config/regional.php).
        // The column comes from the enum, never from the browser.
        $column = $basis->column();
        $hour = match ($basis) {
            SalesDateBasis::OrderDate => 'substr(created_at, 1, 13)',
            SalesDateBasis::PaymentApproval => 'substr(placed_at, 1, 13)',
        };
        $groups = DB::table('orders')->where($column, '>=', $start)->where($column, '<=', $end)
            ->selectRaw($hour.' as utc_hour')->selectRaw(self::IS_PAID.' as is_paid')->selectRaw('status, currency_code, count(*) as orders_count, sum(total_minor) as total_sum, sum(tax_minor) as tax_sum, sum(discount_minor) as discount_sum, sum(shipping_net_minor) as shipping_sum')
            ->groupByRaw($hour)->groupByRaw(self::IS_PAID)->groupBy('status', 'currency_code')->orderByRaw($hour)->get();

        foreach ($groups as $group) {
            $byStatus[(string) $group->status] = ($byStatus[(string) $group->status] ?? 0) + (int) $group->orders_count;

            if (! in_array($group->status, OrderStatus::soldValues(), true) || (int) $group->is_paid === 0) {
                continue;
            }

            $currency = (string) $group->currency_code;
            $day = CarbonImmutable::createFromFormat('!Y-m-d H', (string) $group->utc_hour, 'UTC')?->setTimezone($timezone)->toDateString() ?? '';
            $entry = $currencies[$currency] ?? ['count' => 0, 'total_minor' => 0, 'tax_minor' => 0, 'discount_minor' => 0, 'shipping_minor' => 0, 'average_minor' => 0, 'daily' => []];
            $entry['count'] += (int) $group->orders_count;
            $entry['total_minor'] += (int) $group->total_sum;
            $entry['tax_minor'] += (int) $group->tax_sum;
            $entry['discount_minor'] += (int) $group->discount_sum;
            $entry['shipping_minor'] += (int) $group->shipping_sum;
            $entry['daily'][$day] = ['count' => ($entry['daily'][$day]['count'] ?? 0) + (int) $group->orders_count, 'total_minor' => ($entry['daily'][$day]['total_minor'] ?? 0) + (int) $group->total_sum];
            $currencies[$currency] = $entry;
        }

        // Money paid back counts on the day it left, whenever the order was placed. A currency with refunds only still shows.
        $refunds = ! $withRefunds ? collect() : DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('o.status', 'succeeded')->where('o.resolved_at', '>=', $start)->where('o.resolved_at', '<=', $end)
            ->selectRaw('r.currency_code, sum(r.amount_minor) as refund_sum')->groupBy('r.currency_code')->pluck('refund_sum', 'currency_code');

        foreach ($refunds as $currency => $sum) {
            $currencies[$currency] ??= ['count' => 0, 'total_minor' => 0, 'tax_minor' => 0, 'discount_minor' => 0, 'shipping_minor' => 0, 'average_minor' => 0, 'daily' => []];
        }

        foreach ($currencies as $currency => $entry) {
            ksort($entry['daily']);
            $entry['average_minor'] = $entry['count'] === 0 ? 0 : intdiv($entry['total_minor'] * 2 + $entry['count'], 2 * $entry['count']);
            $entry['refund_minor'] = (int) ($refunds[$currency] ?? 0);
            $entry['net_minor'] = $entry['total_minor'] - $entry['refund_minor'];
            $currencies[$currency] = $entry;
        }

        ksort($byStatus);

        return ['currencies' => $currencies, 'by_status' => $byStatus];
    }
}
