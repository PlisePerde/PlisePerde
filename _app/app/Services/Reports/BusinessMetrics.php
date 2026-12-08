<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The shop-side business measures of vision.md §6.2 for a UTC window: sample buyers who later order, abandonment by
 * checkout step, average order by zone and customer group and the B2B share of turnover. Shares are basis points and
 * money is in minor units per currency; a measure without data is null, never zero. Reads only.
 */
final readonly class BusinessMetrics
{
    private const string SAMPLE_KIND = 'fabric_sample';

    private const int BASIS_POINTS = 10_000;

    private const array STEPS = ['contact', 'address', 'shipping', 'payment'];

    /**
     * Customers who ordered a fabric sample in the window and, afterwards, ordered something that is not a sample.
     * A customer is the account, otherwise the order e-mail.
     *
     * @return array{sample_buyers: int, converted: int, rate_bp: int|null}
     */
    public function sampleToOrder(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $samples = $this->soldOrders()->join('order_items as i', 'i.order_id', '=', 'o.id')->where('i.item_kind', self::SAMPLE_KIND)
            ->where('o.created_at', '>=', $from)->where('o.created_at', '<', $to)->get(['o.user_id', 'c.email', 'o.created_at']);
        $first = [];

        foreach ($samples as $row) {
            $customer = $this->customer($row->user_id, $row->email);

            if ($customer !== null && (! isset($first[$customer]) || $row->created_at < $first[$customer])) {
                $first[$customer] = (string) $row->created_at;
            }
        }

        $converted = 0;

        if ($first !== []) {
            $later = $this->soldOrders()->whereExists(static fn ($query) => $query->from('order_items as i')->whereColumn('i.order_id', 'o.id')->where('i.item_kind', '<>', self::SAMPLE_KIND))
                ->where('o.created_at', '>=', min($first))->get(['o.user_id', 'c.email', 'o.created_at']);
            $seen = [];

            foreach ($later as $row) {
                $customer = $this->customer($row->user_id, $row->email);

                if ($customer !== null && isset($first[$customer]) && (string) $row->created_at > $first[$customer]) {
                    $seen[$customer] = true;
                }
            }

            $converted = count($seen);
        }

        return ['sample_buyers' => count($first), 'converted' => $converted, 'rate_bp' => $this->share($converted, count($first))];
    }

    /**
     * Checkouts started in the window that never became an order, by the furthest step they reached.
     *
     * @return array{started: int, abandoned: int, rate_bp: int|null, by_step_bp: array<string, int|null>}
     */
    public function checkoutAbandonment(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = DB::table('abandoned_checkouts as a')->join('carts', 'carts.id', '=', 'a.cart_id')
            ->where('a.created_at', '>=', $from)->where('a.created_at', '<', $to)
            ->selectRaw('a.checkout_step as step, carts.status as cart_status, count(*) as total')->groupBy('a.checkout_step', 'carts.status')->get();
        $started = (int) $rows->sum('total');
        $abandoned = $rows->where('cart_status', '<>', 'converted');

        return [
            'started' => $started,
            'abandoned' => (int) $abandoned->sum('total'),
            'rate_bp' => $this->share((int) $abandoned->sum('total'), $started),
            'by_step_bp' => array_combine(self::STEPS, array_map(fn (string $step): ?int => $this->share((int) $abandoned->where('step', $step)->sum('total'), $started), self::STEPS)),
        ];
    }

    /**
     * Average sold order per currency, per sales zone and per customer group ("none" for guests and members without one).
     *
     * @return list<array{currency: string, zone: string, group: string, orders: int, average_minor: int}>
     */
    public function averageOrder(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->soldOrders()->join('zones as z', 'z.id', '=', 'o.zone_id')->leftJoin('users as u', 'u.id', '=', 'o.user_id')
            ->leftJoin('customer_groups as g', 'g.id', '=', 'u.customer_group_id')->where('o.total_minor', '>', 0)->where('o.created_at', '>=', $from)->where('o.created_at', '<', $to)
            ->selectRaw("o.currency_code as currency, z.code_key as zone, coalesce(g.code_key, 'none') as customer_group, count(*) as orders_count, sum(o.total_minor) as total_sum")
            ->groupByRaw("o.currency_code, z.code_key, coalesce(g.code_key, 'none')")->orderByRaw("o.currency_code, z.code_key, coalesce(g.code_key, 'none')")->get();

        return array_values($rows->map(static fn (object $row): array => [
            'currency' => (string) $row->currency, 'zone' => (string) $row->zone, 'group' => (string) $row->customer_group,
            'orders' => (int) $row->orders_count, 'average_minor' => intdiv((int) $row->total_sum * 2 + (int) $row->orders_count, 2 * (int) $row->orders_count),
        ])->all());
    }

    /**
     * Turnover of dealers and company invoices as a share of all turnover, per currency.
     *
     * @return array<string, int|null> currency => basis points
     */
    public function b2bShare(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rows = $this->soldOrders()->leftJoin('users as u', 'u.id', '=', 'o.user_id')->where('o.total_minor', '>', 0)->where('o.created_at', '>=', $from)->where('o.created_at', '<', $to)
            ->selectRaw("o.currency_code as currency, o.total_minor as total, case when u.dealer_number is not null or exists (select 1 from order_addresses a where a.order_id = o.id and a.kind = 'billing' and a.customer_type = 'corporate') then 1 else 0 end as b2b")->get();

        return $rows->groupBy('currency')->map(fn (Collection $currency): ?int => $this->share((int) $currency->where('b2b', 1)->sum('total'), (int) $currency->sum('total')))->sortKeys()->all();
    }

    private function soldOrders(): Builder
    {
        return DB::table('orders as o')->leftJoin('order_contacts as c', 'c.order_id', '=', 'o.id')->whereIn('o.status', OrderStatus::soldValues());
    }

    private function customer(mixed $userId, mixed $email): ?string
    {
        if ($userId !== null) {
            return 'user:'.$userId;
        }

        return is_string($email) && $email !== '' ? 'email:'.$email : null;
    }

    private function share(int $part, int $whole): ?int
    {
        return $whole === 0 ? null : intdiv($part * self::BASIS_POINTS * 2 + $whole, 2 * $whole);
    }
}
