<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Illuminate\Support\Facades\DB;

/**
 * Removes the recipient address from old send records (docs/04-database/data-retention.md): the row stays as proof of the
 * send with its masked address, and says when the address was removed.
 */
final readonly class MessageRecipientPruner
{
    private const int BATCH = 1000;

    /**
     * @return int the number of send records emptied
     */
    public function prune(int $days): int
    {
        $before = now()->subDays($days);
        $total = 0;

        do {
            $ids = DB::table('message_logs')->whereNotNull('recipient_key')->where('queued_at', '<', $before)->orderBy('id')->limit(self::BATCH)->pluck('id')->all();
            $changed = $ids === [] ? 0 : DB::table('message_logs')->whereIn('id', $ids)->update(['recipient_key' => null, 'recipient_purged_at' => now()]);
            $total += $changed;
        } while ($changed === self::BATCH);

        return $total;
    }
}
