<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use Illuminate\Support\Facades\DB;

/**
 * An inbound notification that stays unhandled longer than the configured time.
 */
final class WebhookAgeCheck implements ReconciliationCheck
{
    public const string KEY = 'webhook_age';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $cutoff = now()->subMinutes(config()->integer('reconciliation.queue_age_minutes'));
        $differences = [];

        foreach (['webhook_events', 'payment_webhook_events'] as $table) {
            foreach (DB::table($table)->whereIn('status', ['received', 'processing'])->where('received_at', '<', $cutoff)->orderBy('id')->get(['id', 'attempt_count']) as $row) {
                $differences[] = new Difference($table.':'.$row->id, 'unhandled', 0, (int) $row->attempt_count);
            }
        }

        return $differences;
    }
}
