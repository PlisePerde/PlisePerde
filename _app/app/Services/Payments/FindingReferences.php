<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\ReconciliationFinding;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What staff search for in the provider's own panel: the references of the payment attempt a finding is about, directly,
 * through its operation, or as the unknown reference of a notification. No secret and no payload is read.
 */
final readonly class FindingReferences
{
    public function __construct(private ShopClock $clock) {}

    /**
     * @return array{payment_id: string|null, conversation_key: string|null, status: string|null, at: string|null}
     */
    public function of(ReconciliationFinding $finding): array
    {
        [$kind, $id] = array_pad(explode(':', $finding->subject_key, 2), 2, '');

        $attempt = match ($kind) {
            'attempt' => $this->attempt((int) $id),
            'operation' => $this->attempt((int) DB::table('payment_operations')->where('id', (int) $id)->value('payment_attempt_id')),
            default => null,
        };

        if ($attempt instanceof stdClass) {
            return [
                'payment_id' => $attempt->provider_payment_id === null ? null : (string) $attempt->provider_payment_id,
                'conversation_key' => (string) $attempt->provider_conversation_key,
                'status' => (string) __('order_payments.attempt_statuses.'.$attempt->status),
                'at' => $this->clock->panelDateTime($attempt->created_at.' UTC'),
            ];
        }

        $event = $kind === 'event' ? DB::table('payment_webhook_events')->where('id', (int) $id)->first(['provider_object_id', 'received_at']) : null;

        return [
            'payment_id' => $event?->provider_object_id === null ? null : (string) $event->provider_object_id,
            'conversation_key' => null,
            'status' => null,
            'at' => $event === null ? null : $this->clock->panelDateTime($event->received_at.' UTC'),
        ];
    }

    private function attempt(int $id): ?stdClass
    {
        return DB::table('payment_attempts')->where('id', $id)->first(['provider_payment_id', 'provider_conversation_key', 'status', 'created_at']);
    }
}
