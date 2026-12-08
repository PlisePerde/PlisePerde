<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Enums\MessageLogStatus;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The one place that writes `message_logs` (BLD-47). Without a persistent key every attempt is its own row; with one the
 * message keeps a single row whose `attempt_count` grows (BLD-46).
 */
final class MessageLogWriter
{
    public function alreadySent(?string $dedupKey): bool
    {
        return $dedupKey !== null && DB::table('message_logs')->where('dedup_key', $dedupKey)->whereIn('status', MessageLogStatus::leftValues())->exists();
    }

    /**
     * Ties the records of one automation step to its run (OTM-17): the step's own key, or that key followed by a channel.
     */
    public function linkToRun(string $stepKey, int $runId): void
    {
        DB::table('message_logs')->whereNull('automation_run_id')->whereIn('dedup_key', [$stepKey, $stepKey.':mail', $stepKey.':email', $stepKey.':sms', $stepKey.':whatsapp'])->update(['automation_run_id' => $runId]);
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    public function write(array $columns, ?string $dedupKey = null): void
    {
        $this->store($columns + ['queued_at' => now()], $dedupKey);

        if (is_string($columns['provider_message_id'] ?? null) && is_string($columns['provider'] ?? null)) {
            app(EarlyDeliveryReports::class)->applyTo($columns['provider'], $columns['provider_message_id']);
        }
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function store(array $columns, ?string $dedupKey): void
    {

        if ($dedupKey === null) {
            DB::table('message_logs')->insert($columns);

            return;
        }

        try {
            DB::table('message_logs')->insert($columns + ['dedup_key' => $dedupKey]);
        } catch (UniqueConstraintViolationException $exception) {
            $row = DB::table('message_logs')->where('dedup_key', $dedupKey)->first(['id']);

            if ($row === null) {
                // Another unique index (the provider's message id) refused the row.
                throw $exception;
            }

            DB::table('message_logs')->where('id', $row->id)->update($columns + ['attempt_count' => DB::raw('attempt_count + 1')]);
        }
    }
}
