<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use Illuminate\Support\Facades\DB;

/**
 * An outbox message that is due for longer than the configured time was not published.
 */
final class OutboxAgeCheck implements ReconciliationCheck
{
    public const string KEY = 'outbox_age';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $rows = DB::table('outbox_messages')->whereNull('published_at')
            ->where('available_at', '<', now()->subMinutes(config()->integer('reconciliation.queue_age_minutes')))->orderBy('id')->get(['event_id', 'attempt_count']);

        return array_values($rows->map(static fn (object $row): Difference => new Difference('outbox:'.$row->event_id, 'unpublished', 0, (int) $row->attempt_count))->all());
    }
}
