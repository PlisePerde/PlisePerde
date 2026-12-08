<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\HostedCheckoutProvider;
use App\Data\Payments\CallbackOutcome;
use App\Data\Payments\PaymentFinding;
use App\Enums\PaymentOutcome;
use App\Enums\WebhookEventStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The inbox of provider-hosted card notifications (ODM-13, SPY-07): a verified result is stored and committed first, then applied
 * once under a lock on its row (synchronously, ADR-0080). A repeat of a finished event changes nothing; a failed one is marked and
 * the error goes back so the provider sends it again. A verified result no attempt of ours is waiting for stays visible: it is
 * marked ignored and, when no attempt knows the reference at all, goes to the operator queue.
 */
final readonly class HostedNotificationInbox
{
    private const int MAX_ERROR_LENGTH = 500;

    public function __construct(private HostedPayments $payments, private PaymentFindings $findings) {}

    public function receive(HostedCheckoutProvider $provider, CallbackOutcome $outcome): void
    {
        $scope = $outcome->providerScope ?? $provider->scope();
        $key = hash('sha256', implode('|', [$outcome->conversationKey, $outcome->paid ? 'paid' : 'failed', $outcome->providerPaymentId ?? '', $outcome->amountMinor]));

        DB::table('payment_webhook_events')->insertOrIgnore([
            'provider' => $outcome->provider,
            'provider_scope' => $scope,
            'deduplication_key' => $key,
            'event_type' => $outcome->paid ? 'hosted.succeeded' : 'hosted.failed',
            'provider_object_id' => Str::limit($outcome->providerPaymentId ?? $outcome->conversationKey, 128, ''),
            'received_at' => now(),
            'status' => WebhookEventStatus::Received->value,
            // Identifiers and amounts only: a hosted notification body may carry a masked card, which is never stored (SPY-12).
            'verified_payload' => json_encode(['conversation_key' => $outcome->conversationKey, 'paid' => $outcome->paid, 'amount_minor' => $outcome->amountMinor, 'currency' => $outcome->currencyCode], JSON_THROW_ON_ERROR),
        ]);

        $this->apply($outcome, $scope, $key);
    }

    private function apply(CallbackOutcome $outcome, string $scope, string $key): void
    {
        $row = DB::table('payment_webhook_events')->where('provider', $outcome->provider)->where('provider_scope', $scope)->where('deduplication_key', $key);

        try {
            DB::transaction(function () use ($row, $outcome): void {
                $event = (clone $row)->lockForUpdate()->first();

                if ($event === null || ! in_array($event->status, [WebhookEventStatus::Received->value, WebhookEventStatus::Failed->value], true)) {
                    return;
                }

                $applied = $this->payments->complete($outcome);
                $known = $applied instanceof PaymentOutcome || $this->payments->orderOf($outcome) instanceof Order;

                if (! $known) {
                    $this->findings->report(new PaymentFinding(PaymentFinding::UNMATCHED_NOTIFICATION, 'event:'.$event->id, PaymentFinding::detail('unknown_reference', ['provider' => PaymentFinding::providerName($outcome->provider), 'reference' => $outcome->conversationKey]), null, $outcome->amountMinor));
                }

                DB::table('payment_webhook_events')->where('id', $event->id)->update(['status' => ($known ? WebhookEventStatus::Processed : WebhookEventStatus::Ignored)->value, 'processed_at' => now()]);
            });
        } catch (Throwable $error) {
            (clone $row)->whereIn('status', [WebhookEventStatus::Received->value, WebhookEventStatus::Failed->value])
                ->update(['status' => WebhookEventStatus::Failed->value, 'attempt_count' => DB::raw('attempt_count + 1'), 'last_error' => Str::limit($error::class.': '.$error->getMessage(), self::MAX_ERROR_LENGTH, '')]);

            throw $error;
        }
    }
}
