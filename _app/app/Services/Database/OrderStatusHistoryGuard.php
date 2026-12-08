<?php

declare(strict_types=1);

namespace App\Services\Database;

/**
 * Makes the order status history append-only in the database itself (C-004): a row is never edited or removed once written, the
 * only change allowed is the foreign key clearing `actor_user_id` when that user is erased. The application only inserts rows
 * here and an order that has history cannot be deleted (restrict), so no normal path is affected.
 */
final class OrderStatusHistoryGuard
{
    public const string TABLE = 'order_status_history';

    private const array FROZEN = ['id', 'order_id', 'from_status', 'to_status', 'operation_key', 'reason_code', 'actor_type', 'note', 'occurred_at'];

    public static function install(): void
    {
        $actorSet = '(NEW.actor_user_id IS NOT NULL AND '.ImmutableRowTrigger::anyChanged(['actor_user_id']).')';

        ImmutableRowTrigger::create(self::TABLE, '('.ImmutableRowTrigger::anyChanged(self::FROZEN).' OR '.$actorSet.')');
    }

    public static function remove(): void
    {
        ImmutableRowTrigger::drop(self::TABLE);
    }
}
