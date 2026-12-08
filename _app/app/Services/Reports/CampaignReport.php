<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Services\Identity\EmailKey;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Campaign and coupon results of a date range (docs/03-domain/campaigns.md §4, KMP-56). Only really sold orders count, an
 * order counts once per campaign, and a campaign gets one row per currency: currencies are never added together.
 * A buyer is "new" when the order is their first sold order (by account, else by contact e-mail).
 */
final readonly class CampaignReport
{
    public function __construct(private GeneralSettings $general, private RefundedAmounts $refunds) {}

    /**
     * @return list<array{promotion_id: int, promotion: string, kind: string, currency: string, uses: int, discount_minor: int, revenue_minor: int, refunded_minor: int, net_revenue_minor: int, average_minor: int, new_customers: int, returning_customers: int, unknown_customers: int}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;
        $start = $from->shiftTimezone($timezone)->startOfDay()->utc();
        $end = $to->shiftTimezone($timezone)->endOfDay()->utc();
        $rows = [];

        $redemptions = DB::table('promotion_redemptions as r')->join('promotions as p', 'p.id', '=', 'r.promotion_id')->join('orders as o', 'o.id', '=', 'r.order_id')
            ->whereIn('o.status', OrderStatus::soldValues())->where('r.created_at', '>=', $start)->where('r.created_at', '<=', $end)->orderBy('r.id')
            ->select(['p.id as promotion_id', 'p.title', 'p.public_id', 'p.kind', 'r.discount_minor', 'o.id as order_id', 'o.user_id', 'o.currency_code', 'o.total_minor'])
            ->selectSub($this->namingCode(), 'naming_code')
            ->get();

        $firstSold = $this->firstSoldOrders($redemptions);
        $refunded = $this->refunds->grossByOrder($redemptions->pluck('order_id')->unique()->all());

        foreach ($redemptions as $redemption) {
            $key = $redemption->promotion_id.'|'.$redemption->currency_code;
            $row = $rows[$key] ?? ['promotion_id' => (int) $redemption->promotion_id, 'promotion' => $this->campaignName($redemption), 'kind' => (string) $redemption->kind, 'currency' => (string) $redemption->currency_code, 'uses' => 0, 'discount_minor' => 0, 'revenue_minor' => 0, 'refunded_minor' => 0, 'net_revenue_minor' => 0, 'average_minor' => 0, 'new_customers' => 0, 'returning_customers' => 0, 'unknown_customers' => 0];
            $row['uses']++;
            $row['discount_minor'] += (int) $redemption->discount_minor;
            $row['revenue_minor'] += (int) $redemption->total_minor;
            $givenBack = $refunded[(int) $redemption->order_id] ?? 0;
            $row['refunded_minor'] += $givenBack;
            $row['net_revenue_minor'] += (int) $redemption->total_minor - $givenBack;

            match ($firstSold->isNew((int) $redemption->order_id, $redemption->user_id === null ? null : (int) $redemption->user_id)) {
                true => $row['new_customers']++,
                false => $row['returning_customers']++,
                null => $row['unknown_customers']++,
            };

            $rows[$key] = $row;
        }

        foreach ($rows as $key => $row) {
            $row['average_minor'] = intdiv($row['revenue_minor'] * 2 + $row['uses'], 2 * $row['uses']);
            $rows[$key] = $row;
        }

        return array_values($rows);
    }

    /**
     * The campaign's title; without one, the coupon code that names it; a campaign with neither (an automatic one) shows its public id.
     */
    private function campaignName(stdClass $redemption): string
    {
        foreach ([$redemption->title, $redemption->naming_code, $redemption->public_id] as $name) {
            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return '';
    }

    /**
     * A campaign may have many codes: the first one still active names it, or the first of all when every code is switched off.
     */
    private function namingCode(): Builder
    {
        return DB::table('promotion_codes')->select('code_key')->whereColumn('promotion_codes.promotion_id', 'p.id')->orderByDesc('is_active')->orderBy('id')->limit(1);
    }

    /**
     * Looks the earliest sold order of every buyer up in three queries, whatever the number of redemptions.
     *
     * @param  Collection<int, stdClass>  $redemptions
     */
    private function firstSoldOrders(Collection $redemptions): FirstSoldOrders
    {
        $userIds = $redemptions->pluck('user_id')->filter()->unique()->values()->all();
        $guestOrderIds = $redemptions->whereNull('user_id')->pluck('order_id')->unique()->values()->all();
        $emailByOrder = $guestOrderIds === [] ? [] : DB::table('order_contacts')->whereIn('order_id', $guestOrderIds)->pluck('email', 'order_id')->map(static fn (mixed $email): string => is_string($email) ? EmailKey::of($email) : '')->all();
        $emails = array_values(array_unique(array_filter($emailByOrder, static fn (string $email): bool => $email !== '')));

        $byUser = $userIds === [] ? [] : DB::table('orders')->whereIn('status', OrderStatus::soldValues())->whereIn('user_id', $userIds)->groupBy('user_id')->selectRaw('user_id, min(id) as first_id')->pluck('first_id', 'user_id')->all();
        $byEmail = $emails === [] ? [] : DB::table('orders as o')->join('order_contacts as c', 'c.order_id', '=', 'o.id')->whereIn('o.status', OrderStatus::soldValues())->whereIn('c.email_key', $emails)
            ->groupBy('c.email_key')->selectRaw('c.email_key as email_key, min(o.id) as first_id')->pluck('first_id', 'email_key')->all();

        return new FirstSoldOrders($byUser, $byEmail, $emailByOrder);
    }
}
