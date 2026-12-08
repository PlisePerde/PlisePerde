<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Records money the card network took back from a collection (DBS-04-0190): one `refund` operation and one `chargeback` provider
 * effect keyed by the dispute reference, so a repeated notice or a second entry of the same dispute changes nothing. The amount
 * counts against the collection's ceiling like a refund (SPY-10) and never exceeds what is still left of it.
 */
final readonly class ChargebackRecorder
{
    public const string OPERATION_PREFIX = 'chargeback:';

    public function __construct(private CapturedPayments $captured, private AuditLogger $audit) {}

    /**
     * @param  string  $disputeReference  the provider's dispute or chargeback id; the idempotency key of this movement
     * @param  string  $observedVia  `webhook`, `reconciliation` or `admin`
     * @return bool false when this dispute was recorded before
     *
     * @throws RefundNotAllowedException no capture, or the amount is more than the collection still holds
     */
    public function record(Order $order, int $amountMinor, string $disputeReference, string $observedVia = 'admin', ?int $actorId = null): bool
    {
        return DB::transaction(function () use ($order, $amountMinor, $disputeReference, $observedVia, $actorId): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $captures = $this->captured->forOrder($locked->id);

            if ($captures->isEmpty()) {
                throw RefundNotAllowedException::noCapture();
            }

            $effectKey = self::OPERATION_PREFIX.$disputeReference;

            if ($this->recorded($captures, $effectKey)) {
                return false;
            }

            $capture = $amountMinor <= 0 ? null : $captures->first(static fn (stdClass $candidate): bool => $amountMinor <= $candidate->available_minor);

            if ($capture === null) {
                throw RefundNotAllowedException::exceedsCapture();
            }

            $now = now();
            $operationId = DB::table('payment_operations')->insertGetId([
                'payment_attempt_id' => $capture->payment_attempt_id, 'kind' => 'refund', 'operation_key' => self::OPERATION_PREFIX.$capture->id.':'.$disputeReference,
                'amount_minor' => $amountMinor, 'status' => 'succeeded', 'attempt_count' => 1, 'created_at' => $now, 'resolved_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('payment_provider_effects')->insert([
                'payment_operation_id' => $operationId, 'provider' => $capture->provider, 'provider_scope' => $capture->provider_scope, 'effect_kind' => 'chargeback',
                'provider_effect_key' => $effectKey, 'amount_minor' => $amountMinor, 'observed_via' => $observedVia, 'observed_at' => $now,
            ]);
            $this->audit->record('payment', 'chargeback_recorded', 'Chargeback recorded', ['order' => $locked->public_id, 'amount_minor' => $amountMinor, 'currency' => $locked->currency_code, 'dispute' => $disputeReference, 'observed_via' => $observedVia, 'actor' => $actorId]);

            return true;
        });
    }

    /**
     * @param  Collection<int, stdClass>  $captures
     */
    private function recorded(Collection $captures, string $effectKey): bool
    {
        return DB::table('payment_provider_effects')->whereIn('provider', $captures->pluck('provider')->unique()->all())
            ->where('effect_kind', 'chargeback')->where('provider_effect_key', $effectKey)->exists();
    }
}
