<?php

declare(strict_types=1);

namespace App\Services\Outbox;

use Illuminate\Support\Facades\DB;

/**
 * Remembers in the database which relay event a handler already acted on, so a redelivery after a cache wipe still
 * sends nothing twice. A handler claims before it sends and releases when the send fails, so the retry can run.
 */
final class HandledEvents
{
    /**
     * @return bool true when this call took the marker, false when it was already taken
     */
    public function claim(string $marker): bool
    {
        return DB::table('handled_events')->insertOrIgnore(['marker' => $marker, 'created_at' => now()]) === 1;
    }

    public function release(string $marker): void
    {
        DB::table('handled_events')->where('marker', $marker)->delete();
    }

    /**
     * Deletes markers older than the relay's memory window; a redelivery that late no longer happens.
     */
    public function prune(): int
    {
        return DB::table('handled_events')->where('created_at', '<', now()->subDays(config()->integer('notification_limits.event_marker_days')))->delete();
    }
}
