<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Work that should have moved on: M8 expired leases (payment operations and outbox), M9 unallocated stock reservations past
 * their deadline (the release task runs every minute) and M10 payment operations whose result is still unknown.
 */
final class StalledWorkProbe implements HealthProbe
{
    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        return array_values(array_filter([$this->expiredLeases(), $this->overdueReservations(), $this->unknownPayments()]));
    }

    private function expiredLeases(): ?HealthFinding
    {
        $count = DB::table('payment_operations')->where('status', 'processing')->where('lease_expires_at', '<', now())->count()
            + DB::table('outbox_messages')->whereNull('published_at')->whereNotNull('lease_token')->where('lease_expires_at', '<', now())->count();

        return Threshold::atLeast('expired_leases')->judge($count, 'M8', HealthFinding::P2, ':value lease(s) expired without a result (limit :limit).');
    }

    private function overdueReservations(): ?HealthFinding
    {
        $count = DB::table('inventory_reservations')->whereNull('closed_at')->whereNull('allocated_at')
            ->where('expires_at', '<', now()->subMinutes(config()->integer('ops_alert.reservation_grace_minutes')))->count();

        return Threshold::atLeast('overdue_reservations')->judge($count, 'M9', HealthFinding::P2, ':value reservation(s) are still open past their deadline (limit :limit).');
    }

    private function unknownPayments(): ?HealthFinding
    {
        $oldest = DB::table('payment_operations')->where('status', 'unknown')->min('created_at');

        return $oldest === null ? null : Threshold::above('unknown_payment_minutes')->judge((int) Carbon::parse((string) $oldest)->diffInMinutes(now(), true), 'M10', HealthFinding::P1, 'A payment operation has had an unknown result for :value minutes (limit :limit).');
    }
}
