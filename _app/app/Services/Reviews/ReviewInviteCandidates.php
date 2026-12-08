<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Orders due for a review invitation (YRM-35, YRM-36, HZM-42). The delivery counts from the installation confirmation of a
 * fitted order, otherwise from the last parcel, or from the recorded delivery of an order handed over without a parcel. An
 * order waiting for another installation visit, one with nothing left to review, and lines in a running return are left out.
 */
final readonly class ReviewInviteCandidates
{
    public const int BATCH = 200;

    /** Installation visits that are still ahead: the order is not fully fitted yet. */
    private const array OPEN_VISITS = [AppointmentStatus::Requested, AppointmentStatus::Confirmed, AppointmentStatus::Rescheduled, AppointmentStatus::InProgress, AppointmentStatus::Disputed];

    /**
     * One page of order ids (ascending) after `$afterId`, so a caller can walk all of them: orders that stay due but cannot be invited
     * (no address, opted out) must never fill the first page for ever and hide newer ones.
     *
     * @return list<int> order ids whose delivery happened on or before the cut-off
     */
    public function due(CarbonInterface $cutoff, int $afterId = 0): array
    {
        return array_values(DB::table('orders as o')->where('o.id', '>', $afterId)->whereIn('o.status', OrderStatus::receivedValues())
            ->whereNotExists(static fn (Builder $query) => $query->select(DB::raw(1))->from('review_invites')->whereColumn('review_invites.order_id', 'o.id'))
            ->where(fn (Builder $delivered) => $this->deliveredBy($delivered, $cutoff))
            ->whereNotExists(fn (Builder $query) => $query->select(DB::raw(1))->from('appointments')->whereColumn('appointments.order_id', 'o.id')
                ->where('appointments.kind', 'installation')->whereIn('appointments.status', array_column(self::OPEN_VISITS, 'value')))
            ->whereExists(fn (Builder $query) => $this->inviteableLines($query))
            ->orderBy('o.id')->limit(self::BATCH)->pluck('o.id')->map(intval(...))->all());
    }

    private function deliveredBy(Builder $query, CarbonInterface $cutoff): void
    {
        $query
            // A fitted order: every installation confirmation is old enough.
            ->where(static fn (Builder $fitted) => $fitted
                ->whereExists(static fn (Builder $confirmed) => $confirmed->select(DB::raw(1))->from('delivery_confirmations')->whereColumn('delivery_confirmations.order_id', 'o.id'))
                ->whereNotExists(static fn (Builder $recent) => $recent->select(DB::raw(1))->from('delivery_confirmations')->whereColumn('delivery_confirmations.order_id', 'o.id')->where('delivery_confirmations.confirmed_at', '>', $cutoff)))
            // Parcels: every parcel arrived early enough.
            ->orWhere(static fn (Builder $parcels) => $parcels
                ->whereNotExists(static fn (Builder $confirmed) => $confirmed->select(DB::raw(1))->from('delivery_confirmations')->whereColumn('delivery_confirmations.order_id', 'o.id'))
                ->whereExists(static fn (Builder $any) => $any->select(DB::raw(1))->from('shipments')->whereColumn('shipments.order_id', 'o.id'))
                ->whereNotExists(static fn (Builder $open) => $open->select(DB::raw(1))->from('shipments')->whereColumn('shipments.order_id', 'o.id')
                    ->where(static fn (Builder $late) => $late->whereNull('shipments.delivered_at')->orWhere('shipments.delivered_at', '>', $cutoff))))
            // Handed over without a parcel (own team or pickup): the recorded delivery counts.
            ->orWhere(static fn (Builder $handed) => $handed
                ->whereNotExists(static fn (Builder $confirmed) => $confirmed->select(DB::raw(1))->from('delivery_confirmations')->whereColumn('delivery_confirmations.order_id', 'o.id'))
                ->whereNotExists(static fn (Builder $any) => $any->select(DB::raw(1))->from('shipments')->whereColumn('shipments.order_id', 'o.id'))
                ->whereExists(static fn (Builder $history) => $history->select(DB::raw(1))->from('order_status_history')->whereColumn('order_status_history.order_id', 'o.id')
                    ->where('order_status_history.to_status', OrderStatus::Delivered->value)->where('order_status_history.occurred_at', '<=', $cutoff)));
    }

    private function inviteableLines(Builder $query): void
    {
        $query->select(DB::raw(1))->from('order_items as i')->whereColumn('i.order_id', 'o.id')->whereNotNull('i.product_id')
            ->whereNotExists(static fn (Builder $reviewed) => $reviewed->select(DB::raw(1))->from('reviews')->whereColumn('reviews.order_item_id', 'i.id'))
            ->whereNotExists(static fn (Builder $returning) => $returning->select(DB::raw(1))->from('return_items as ri')
                ->join('returns as rt', 'rt.id', '=', 'ri.return_id')->whereColumn('ri.order_item_id', 'i.id')
                ->whereNotIn('rt.status', [ReturnStatus::Rejected->value, ReturnStatus::CancelledByCustomer->value, ReturnStatus::Closed->value]));
    }
}
