<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\StockAlert;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * "Seen" is the one move a person makes on a stock alert: open -> seen, once. Opening and resolving belong to StockAlertService.
 */
final readonly class StockAlertAcknowledgement
{
    private const string OPEN = 'open';

    private const string SEEN = 'seen';

    public function __construct(private AuditLogger $audit) {}

    public function isOpen(StockAlert $alert): bool
    {
        return $alert->status === self::OPEN;
    }

    /**
     * @return bool false when the alert was not open any more; nothing is written or logged then
     */
    public function markSeen(StockAlert $alert, User $actor): bool
    {
        $changed = StockAlert::query()->toBase()->where('id', $alert->getKey())->where('status', self::OPEN)
            ->update(['status' => self::SEEN, 'seen_at' => now(), 'seen_by_user_id' => $actor->id]) === 1;

        if ($changed) {
            $this->audit->record('stock', 'alert_seen', 'Stock alert marked as seen', ['material_id' => $alert->material_id], $alert, $actor);
        }

        return $changed;
    }
}
