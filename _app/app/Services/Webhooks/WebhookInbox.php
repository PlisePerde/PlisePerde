<?php

declare(strict_types=1);

namespace App\Services\Webhooks;

use App\Enums\WebhookEventStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Inbox for non-payment webhooks (SSY-05, Q-24): a verified event is stored before the endpoint answers `2xx`, and the same
 * deduplication key is applied once. A handling that failed is retried when the sender delivers the event again; the claim
 * is atomic, so two deliveries never retry the same event together (ADR 0080). Payment webhooks keep their own inbox (`payment_webhook_events`).
 */
final readonly class WebhookInbox
{
    private const int MAX_ERROR_LENGTH = 500;

    /**
     * @param  array<string, mixed>  $payload  the verified content; never raw secrets or card data
     * @return int|null the row id to handle (new, or a failed one claimed for a retry), or null when nothing is left to do
     */
    public function store(string $source, string $scope, string $deduplicationKey, string $eventType, ?string $externalObjectId, array $payload, ?CarbonInterface $occurredAt = null): ?int
    {
        try {
            DB::table('webhook_events')->insert([
                'source' => $source,
                'source_scope' => $scope,
                'deduplication_key' => $deduplicationKey,
                'event_type' => $eventType,
                'external_object_id' => $externalObjectId,
                'received_at' => now(),
                'occurred_at' => $occurredAt,
                'status' => WebhookEventStatus::Received->value,
                'verified_payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            ]);
            $inserted = 1;
        } catch (UniqueConstraintViolationException) {
            // Only a repeated key counts as "already stored"; any other database error is thrown, so the event is not silently lost behind a 2xx answer.
            $inserted = 0;
        }

        $event = DB::table('webhook_events')->where('source', $source)->where('source_scope', $scope)->where('deduplication_key', $deduplicationKey);

        if ($inserted === 1) {
            return (int) $event->value('id');
        }

        return $this->claimFailed($event);
    }

    /**
     * @param  Builder  $event  the query of one stored event
     */
    private function claimFailed(Builder $event): ?int
    {
        $claimed = (clone $event)->where('status', WebhookEventStatus::Failed->value)->update(['status' => WebhookEventStatus::Received->value]);

        return $claimed === 1 ? (int) $event->value('id') : null;
    }

    /**
     * Runs the handling of a stored event: a failure marks the row `failed` (so the sender's redelivery claims it again) and is thrown on.
     *
     * @param  \Closure(): void  $handling
     */
    public function guard(int $id, \Closure $handling): void
    {
        try {
            $handling();
        } catch (Throwable $error) {
            $this->markFailed($id, $error);

            throw $error;
        }
    }

    public function markProcessed(int $id): void
    {
        DB::table('webhook_events')->where('id', $id)->update(['status' => WebhookEventStatus::Processed->value, 'processed_at' => now()]);
    }

    public function markIgnored(int $id): void
    {
        DB::table('webhook_events')->where('id', $id)->update(['status' => WebhookEventStatus::Ignored->value, 'processed_at' => now()]);
    }

    public function markFailed(int $id, Throwable $error): void
    {
        DB::table('webhook_events')->where('id', $id)->update([
            'status' => WebhookEventStatus::Failed->value,
            'attempt_count' => DB::raw('attempt_count + 1'),
            'last_error' => Str::limit($error::class.': '.$error->getMessage(), self::MAX_ERROR_LENGTH, ''),
        ]);
    }
}
