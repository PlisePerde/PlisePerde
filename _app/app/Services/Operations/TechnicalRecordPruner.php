<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Time limits of the technical records (data-retention.md RET-08): published outbox rows and old one-time codes are deleted, the verified bodies of
 * handled webhook events are emptied (the row stays as the audit trail, `payload_purged_at` says when).
 */
final readonly class TechnicalRecordPruner
{
    /**
     * @var list<string>
     */
    private const array WEBHOOK_TABLES = ['payment_webhook_events', 'webhook_events'];

    public function pruneOutbox(): int
    {
        $days = config('outbox.retention_days');

        if (! is_int($days) || $days < 1) {
            return 0;
        }

        return $this->inBatches(
            static fn (): Builder => DB::table('outbox_messages')->whereNotNull('published_at')->where('published_at', '<', now()->subDays($days)),
            static fn (array $ids): int => DB::table('outbox_messages')->whereIn('id', $ids)->delete(),
        );
    }

    public function pruneWebhookBodies(): int
    {
        $days = config('payments.webhook_payload_retention_days');

        if (! is_int($days) || $days < 1) {
            return 0;
        }

        $emptied = 0;

        foreach (self::WEBHOOK_TABLES as $table) {
            $emptied += $this->inBatches(
                static fn (): Builder => DB::table($table)->whereNotNull('verified_payload')->whereNotNull('processed_at')->where('processed_at', '<', now()->subDays($days)),
                static fn (array $ids): int => DB::table($table)->whereIn('id', $ids)->update(['verified_payload' => null, 'payload_purged_at' => now()]),
            );
        }

        return $emptied;
    }

    /**
     * Ends due rows in statements of `ops.prune.batch_size` so no statement locks a large table (data-retention.md §3).
     *
     * @param  Closure(): Builder  $due  must stop matching a row once it is ended
     * @param  Closure(list<int>): int  $end
     */
    private function inBatches(Closure $due, Closure $end): int
    {
        $ended = 0;

        while (($ids = array_values(array_map(intval(...), $due()->orderBy('id')->limit(config()->integer('ops.prune.batch_size'))->pluck('id')->all()))) !== []) {
            $ended += $end($ids);
        }

        return $ended;
    }
}
