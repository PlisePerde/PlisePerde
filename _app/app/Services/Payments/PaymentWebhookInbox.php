<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Payments\PaymentFinding;
use App\Data\Payments\ProviderCharge;
use App\Data\Payments\WebhookEvent;
use App\Enums\PaymentOutcome;
use App\Enums\WebhookEventStatus;
use App\Models\Order;
use App\Services\Database\UniqueInsert;
use App\Services\Notifications\PaymentNotices;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Receives provider notifications: verify the signature on the raw body, store the event, answer fast, and apply it
 * once (ODM-13, SPY-07). A repeated or late event never changes more than the first one did. A handling that fails is
 * recorded (`failed`, attempt count, error) and the error goes on to the endpoint, so the provider delivers the event again;
 * that delivery is applied again under the row lock (ADR 0080).
 */
final readonly class PaymentWebhookInbox
{
    private const int MAX_ERROR_LENGTH = 500;

    private const string AWAITING_RECORD = 'local_record_missing';

    private const string REPLAY_KEY = '_event';

    public function __construct(private OrderPayments $payments, private PaymentFindings $findings) {}

    /**
     * Applies a stored notification again from what was kept of it.
     */
    public function replay(PaymentProvider $provider, int $rowId): void
    {
        $row = DB::table('payment_webhook_events')->where('id', $rowId)->first();
        $payload = $row === null ? null : json_decode((string) $row->verified_payload, true);
        $event = is_array($payload) ? ($payload[self::REPLAY_KEY] ?? null) : null;

        if ($row === null || ! is_array($event)) {
            return;
        }

        $this->apply($provider, new WebhookEvent(
            (string) $row->deduplication_key,
            (string) $row->event_type,
            (string) $event['conversation_key'],
            new ProviderCharge((string) $event['payment_id'], (string) $event['status'], (int) $event['amount_minor'], (string) $event['currency']),
            array_diff_key($payload, [self::REPLAY_KEY => true]),
        ));
    }

    /**
     * @return bool false when the signature is invalid and nothing was stored
     */
    public function receive(PaymentProvider $provider, string $rawBody, string $signature): bool
    {
        $event = $provider->parseWebhook($rawBody, $signature);

        if (! $event instanceof WebhookEvent) {
            return false;
        }

        $inserted = UniqueInsert::attempt('payment_webhook_events', [
            'provider' => $provider->code(),
            'provider_scope' => $provider->scope(),
            'deduplication_key' => $event->deduplicationKey,
            'event_type' => $event->type,
            'provider_object_id' => $event->charge->providerPaymentId,
            'received_at' => now(),
            'status' => 'received',
            'verified_payload' => json_encode($event->payload + [self::REPLAY_KEY => [
                'conversation_key' => $event->conversationKey, 'payment_id' => $event->charge->providerPaymentId, 'status' => $event->charge->status,
                'amount_minor' => $event->charge->amountMinor, 'currency' => $event->charge->currencyCode,
            ]], JSON_THROW_ON_ERROR),
        ]);

        if (! $inserted && ! $this->matchesStored($provider, $event)) {
            return true;
        }

        if ($inserted || $this->isUnfinished($provider, $event)) {
            $this->apply($provider, $event);
        }

        return true;
    }

    /**
     * A repeated key must carry the same notification (database contract): other content under a known key is not a resend.
     * It is not applied and is reported for a person to look at.
     */
    private function matchesStored(PaymentProvider $provider, WebhookEvent $event): bool
    {
        $stored = DB::table('payment_webhook_events')->where('provider', $provider->code())->where('provider_scope', $provider->scope())
            ->where('deduplication_key', $event->deduplicationKey)->first(['provider_object_id', 'verified_payload']);

        if ($stored === null) {
            return false;
        }

        $kept = json_decode((string) $stored->verified_payload, true)[self::REPLAY_KEY] ?? [];
        $same = $stored->provider_object_id === $event->charge->providerPaymentId
            && (int) ($kept['amount_minor'] ?? $event->charge->amountMinor) === $event->charge->amountMinor
            && (string) ($kept['currency'] ?? $event->charge->currencyCode) === $event->charge->currencyCode;

        if (! $same) {
            report(new RuntimeException('A payment notification repeats a known key with different content ('.$provider->code().').'));
        }

        return $same;
    }

    /**
     * A resend of an event whose first handling crashed (the row is still `received` or was marked `failed`) must be handled again; settling is idempotent, so a
     * repeat of a finished event stays a no-op.
     */
    private function isUnfinished(PaymentProvider $provider, WebhookEvent $event): bool
    {
        return DB::table('payment_webhook_events')->where('provider', $provider->code())->where('provider_scope', $provider->scope())
            ->where('deduplication_key', $event->deduplicationKey)->whereIn('status', [WebhookEventStatus::Received->value, WebhookEventStatus::Failed->value])->exists();
    }

    /**
     * Handles the stored event under a lock on its row: a second delivery that arrives while the first is still being handled
     * waits, then finds the row finished and does nothing, so one notification has exactly one financial effect (AC-DB-11).
     */
    private function apply(PaymentProvider $provider, WebhookEvent $event): void
    {
        try {
            DB::transaction(function () use ($provider, $event): void {
                $row = DB::table('payment_webhook_events')->where('provider', $provider->code())->where('provider_scope', $provider->scope())->where('deduplication_key', $event->deduplicationKey)->lockForUpdate()->first();

                if ($row === null || ! in_array($row->status, [WebhookEventStatus::Received->value, WebhookEventStatus::Failed->value], true)) {
                    return;
                }

                $this->handle($provider, $event, (int) $row->id);
            }, attempts: max(1, config()->integer('database.transaction_attempts')));
        } catch (Throwable $error) {
            $this->recordFailure($provider, $event, $error);

            throw $error;
        }
    }

    /**
     * A handling that threw is tried again after the same waits as a notification that overtook its payment record; after the
     * last wait the row stays `failed` with no next attempt and joins the operator queue once (contract §8).
     */
    private function recordFailure(PaymentProvider $provider, WebhookEvent $event, Throwable $error): void
    {
        $row = DB::table('payment_webhook_events')->where('provider', $provider->code())->where('provider_scope', $provider->scope())
            ->where('deduplication_key', $event->deduplicationKey)->whereIn('status', [WebhookEventStatus::Received->value, WebhookEventStatus::Failed->value])->first(['id', 'attempt_count']);

        if ($row === null) {
            return;
        }

        $attempts = (int) $row->attempt_count + 1;
        $waits = array_values(array_map(intval(...), config()->array('payments.webhook_retry_minutes')));
        $wait = $waits[$attempts - 1] ?? null;

        DB::table('payment_webhook_events')->where('id', $row->id)->update([
            'status' => 'failed',
            'attempt_count' => $attempts,
            'next_attempt_at' => $wait === null ? null : now()->addMinutes($wait),
            'last_error' => Str::limit($error::class.': '.$error->getMessage(), self::MAX_ERROR_LENGTH, ''),
        ]);

        if ($wait === null && $attempts === count($waits) + 1) {
            $this->findings->report(new PaymentFinding(PaymentFinding::UNMATCHED_NOTIFICATION, 'event:'.$row->id, PaymentFinding::detail('notification_failed', ['provider' => PaymentFinding::providerName($provider->code()), 'reference' => $event->conversationKey]), null, $event->charge->amountMinor));
        }
    }

    private function handle(PaymentProvider $provider, WebhookEvent $event, int $rowId): void
    {
        $attempt = DB::table('payment_attempts')->where('provider', $provider->code())->where('provider_scope', $provider->scope())->where('provider_conversation_key', $event->conversationKey)->first();

        if ($attempt === null) {
            $this->awaitLocalRecord($rowId, $provider, $event);

            return;
        }

        $alreadyCaptured = DB::table('payment_provider_effects')->where('provider', $provider->code())->where('provider_scope', $provider->scope())->where('effect_kind', 'capture')->where('provider_effect_key', $event->charge->providerPaymentId)->exists();

        if (! $alreadyCaptured && $attempt->status !== 'succeeded') {
            $operation = DB::table('payment_operations')->where('payment_attempt_id', $attempt->id)->where('kind', 'capture')->orderByDesc('id')->first();

            if ($operation !== null) {
                $order = Order::query()->findOrFail((int) $attempt->order_id);
                $result = $this->payments->settle($order, (int) $attempt->id, (int) $operation->id, $provider, $event->charge, 'webhook');

                // A refused card reported by the provider's notification is told to the customer as the reconciliation tells it (S-VC-6); a repeat finds the attempt already failed.
                if ($result === PaymentOutcome::Declined && $attempt->status !== 'failed') {
                    app(PaymentNotices::class)->publish(PaymentNotices::PAYMENT_FAILED, $order);
                }
            }
        }

        DB::table('payment_webhook_events')->where('id', $rowId)->update(['status' => 'processed', 'processed_at' => now(), 'next_attempt_at' => null, 'last_error' => null]);
    }

    /**
     * The notification can overtake the commit of its payment record: it waits 1, 5, 15 and 60 minutes. After the last wait it
     * stays `failed` with no next attempt and joins the operator queue once: a verified event we cannot place is never dropped
     * silently (contract §8).
     */
    private function awaitLocalRecord(int $rowId, PaymentProvider $provider, WebhookEvent $event): void
    {
        $attempts = (int) DB::table('payment_webhook_events')->where('id', $rowId)->value('attempt_count') + 1;
        $waits = array_values(array_map(intval(...), config()->array('payments.webhook_retry_minutes')));
        $wait = $waits[$attempts - 1] ?? null;

        DB::table('payment_webhook_events')->where('id', $rowId)->update([
            'status' => 'failed', 'attempt_count' => $attempts, 'last_error' => self::AWAITING_RECORD,
            'next_attempt_at' => $wait === null ? null : now()->addMinutes($wait),
        ]);

        if ($wait === null && $attempts === count($waits) + 1) {
            $this->findings->report(new PaymentFinding(PaymentFinding::UNMATCHED_NOTIFICATION, 'event:'.$rowId, PaymentFinding::detail('unknown_reference', ['provider' => PaymentFinding::providerName($provider->code()), 'reference' => $event->conversationKey]), null, $event->charge->amountMinor));
        }
    }
}
