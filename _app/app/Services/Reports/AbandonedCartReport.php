<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Settings\AutomationSettings;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Results of the abandoned-checkout series for a date range (docs/03-domain/automations.md OTM-40). A checkout counts as
 * recovered only when the customer clicked the recovery link and ordered within the attribution window after the click;
 * revenue is per currency and currencies are never added together.
 */
final readonly class AbandonedCartReport
{
    private const array STEPS = ['contact', 'address', 'shipping', 'payment'];

    public function __construct(private GeneralSettings $general, private AutomationSettings $automation) {}

    /**
     * @return array{started: int, by_step: array<string, int>, sent: int, failed: int, skipped: array<string, int>, opted_out: int, completed_without_link: int, recovered: list<array{currency: string, count: int, revenue_minor: int}>, abandoned_value: list<array{currency: string, carts: int, value_minor: int}>, by_channel: array<string, array{sent: int, carts: int, recovered: int}>}
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();

        // One grouped query per table: the totals are added up from the groups instead of being counted again.
        $byStep = array_fill_keys(self::STEPS, 0);
        $started = 0;
        $optedOut = 0;
        $checkouts = DB::table('abandoned_checkouts')->where('created_at', '>=', $start)->where('created_at', '<=', $end)
            ->selectRaw('checkout_step, status, count(*) as total')->groupBy('checkout_step', 'status')->get();

        foreach ($checkouts as $row) {
            $byStep[(string) $row->checkout_step] = ($byStep[(string) $row->checkout_step] ?? 0) + (int) $row->total;
            $started += (int) $row->total;
            $optedOut += $row->status === 'opted_out' ? (int) $row->total : 0;
        }

        $sent = 0;
        $failed = 0;
        $skipped = [];
        $runs = DB::table('automation_runs')->where('automation_key', 'abandoned_checkout')->where('executed_at', '>=', $start)->where('executed_at', '<=', $end)
            ->whereIn('status', ['sent', 'skipped', 'failed'])->selectRaw('status, skip_reason, channel, count(*) as total')->groupBy('status', 'skip_reason', 'channel')->orderBy('skip_reason')->orderBy('channel')->get();
        $channels = [];

        foreach ($runs as $row) {
            if ($row->status === 'sent') {
                $sent += (int) $row->total;
            } elseif ($row->status === 'failed') {
                $failed += (int) $row->total;
            } else {
                $skipped[(string) $row->skip_reason] = ($skipped[(string) $row->skip_reason] ?? 0) + (int) $row->total;
            }
        }

        // One set and one unit per channel: the checkouts started in the range, counted once however many messages they got.
        $cohort = DB::table('automation_runs as r')->join('abandoned_checkouts as a', 'a.cart_id', '=', 'r.cart_id')
            ->where('r.automation_key', 'abandoned_checkout')->where('r.status', 'sent')->where('a.created_at', '>=', $start)->where('a.created_at', '<=', $end)
            ->groupBy('r.channel')->orderBy('r.channel')->selectRaw('r.channel as channel, count(*) as messages, count(distinct r.cart_id) as carts')->get();

        foreach ($cohort as $row) {
            $channels[(string) $row->channel] = ['sent' => (int) $row->messages, 'carts' => (int) $row->carts, 'recovered' => 0];
        }

        [$recovered, $withoutLink, $recoveredByChannel] = $this->recovered($start, $end);

        foreach ($recoveredByChannel as $channel => $count) {
            $channels[$channel] ??= ['sent' => 0, 'carts' => 0, 'recovered' => 0];
            $channels[$channel]['recovered'] = $count;
        }

        return [
            'started' => $started,
            'by_step' => $byStep,
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => $skipped,
            'opted_out' => $optedOut,
            'completed_without_link' => $withoutLink,
            'recovered' => $recovered,
            'abandoned_value' => $this->abandonedValue($start, $end),
            'by_channel' => $channels,
        ];
    }

    /**
     * The value left in the baskets of checkouts started in the range that were not recovered (CF-03): per currency, the sum of
     * the shown unit price times the quantity of each line that has one. It is the price the customer saw, not an order total:
     * the checkout prices again, and lines without a shown price add nothing. Currencies are never added together.
     *
     * @return list<array{currency: string, carts: int, value_minor: int}>
     */
    private function abandonedValue(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = DB::table('abandoned_checkouts as a')->join('carts as c', 'c.id', '=', 'a.cart_id')->join('cart_items as i', 'i.cart_id', '=', 'c.id')
            ->where('a.status', '!=', 'recovered')->where('a.created_at', '>=', $start)->where('a.created_at', '<=', $end)->whereNotNull('i.quoted_unit_price_minor')
            ->groupBy('c.currency_code')->orderBy('c.currency_code')
            ->selectRaw('c.currency_code as currency, count(distinct a.cart_id) as carts, sum(i.quoted_unit_price_minor * i.quantity) as value_minor')->get();

        return array_values($rows->map(static fn (object $row): array => ['currency' => (string) $row->currency, 'carts' => (int) $row->carts, 'value_minor' => (int) $row->value_minor])->all());
    }

    /**
     * A recovery counts for the channel of the last reminder that reached the cart before it.
     *
     * @return array{0: list<array{currency: string, count: int, revenue_minor: int}>, 1: int, 2: array<string, int>}
     */
    private function recovered(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $window = max(0, (int) $this->automation->abandoned_cart_attribution_days);
        $rows = DB::table('abandoned_checkouts as a')->join('orders as o', 'o.id', '=', 'a.recovered_order_id')
            ->where('a.status', 'recovered')->whereIn('o.status', OrderStatus::soldValues())->where('a.created_at', '>=', $start)->where('a.created_at', '<=', $end)
            ->orderBy('a.id')->select(['a.recovery_clicked_at', 'o.created_at as ordered_at', 'o.currency_code', 'o.total_minor'])
            ->selectSub(DB::table('automation_runs as r')->whereColumn('r.cart_id', 'a.cart_id')->where('r.automation_key', 'abandoned_checkout')->where('r.status', 'sent')->orderByDesc('r.executed_at')->orderByDesc('r.id')->limit(1)->select('r.channel'), 'channel')
            ->get();

        $byCurrency = [];
        $withoutLink = 0;
        $byChannel = [];

        foreach ($rows as $row) {
            $clicked = $row->recovery_clicked_at === null ? null : CarbonImmutable::parse((string) $row->recovery_clicked_at, 'UTC');
            $ordered = CarbonImmutable::parse((string) $row->ordered_at, 'UTC');

            if (! $clicked instanceof CarbonImmutable || $ordered->lessThan($clicked) || $ordered->greaterThan($clicked->addDays($window))) {
                $withoutLink++;

                continue;
            }

            if (is_string($row->channel)) {
                $byChannel[$row->channel] = ($byChannel[$row->channel] ?? 0) + 1;
            }

            $currency = (string) $row->currency_code;
            $byCurrency[$currency] ??= ['currency' => $currency, 'count' => 0, 'revenue_minor' => 0];
            $byCurrency[$currency]['count']++;
            $byCurrency[$currency]['revenue_minor'] += (int) $row->total_minor;
        }

        return [array_values($byCurrency), $withoutLink, $byChannel];
    }
}
