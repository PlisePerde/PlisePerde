<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use Illuminate\Support\Facades\DB;

/**
 * An expired reservation that nothing allocated or released: the releaser is late (schema/inventory-production.md §5).
 */
final class OpenReservationsCheck implements ReconciliationCheck
{
    public const string KEY = 'open_reservations';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $rows = DB::table('inventory_reservations')->whereNull('closed_at')->whereNull('allocated_at')
            ->where('expires_at', '<', now()->subMinutes(config()->integer('reconciliation.expiry_grace_minutes')))
            ->whereRaw('quantity - consumed_qty - released_qty > 0')->orderBy('id')
            ->selectRaw('id, quantity - consumed_qty - released_qty as held')->get();

        return array_values($rows->map(static fn (object $row): Difference => new Difference('reservation:'.$row->id, 'expired_but_holding', 0, (int) $row->held))->all());
    }
}
