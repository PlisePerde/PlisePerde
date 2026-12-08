<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentProvider;
use App\Data\Payments\PaymentFinding;
use App\Services\Returns\ReturnRefunds;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Resolves provider refunds whose answer never arrived (SPY-04). A provider with a repeat key is asked again with the refund's own
 * key, which it answers with the original result instead of moving money twice; others, and refunds unanswered after the limit,
 * go to the operator queue. An unanswered refund is never assumed failed.
 */
final readonly class UnknownRefundReconciler
{
    public function __construct(private RefundSettlement $settlement, private PaymentSettings $settings, private ReturnRefunds $returns, private PaymentFindings $findings) {}

    /**
     * @param  array<string, PaymentProvider>  $providers  keyed by provider code
     * @return int number of refunds that reached a final state
     */
    public function reconcile(array $providers): int
    {
        $resolved = 0;
        $cutoff = now()->subMinutes($this->settings->reconcile_unknown_minutes);
        $operations = DB::table('payment_operations as o')
            ->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->join('refunds as r', 'r.refund_operation_id', '=', 'o.id')
            ->where('o.kind', 'refund')->where('r.method', 'provider_api')->whereIn('o.status', ['unknown', 'processing'])->where('o.updated_at', '<=', $cutoff)
            ->orderBy('o.id')
            ->get(['o.id', 'o.amount_minor', 'o.attempt_count', 'a.provider', 'a.provider_payment_id']);

        foreach ($operations as $operation) {
            $provider = $providers[$operation->provider] ?? null;

            if ($provider === null || $operation->provider_payment_id === null) {
                continue;
            }

            // Without a repeat key a second call could move the money twice, and a refund unanswered for too long needs a person
            // (ODM-10, SPY-04): both wait in the operator queue and stay unknown.
            $repeatable = ! $provider instanceof HostedRefundGateway || $provider->repeatsRefundsSafely();

            if (! $repeatable || (int) $operation->attempt_count >= $this->settings->unknown_max_attempts) {
                $this->findings->report(new PaymentFinding(PaymentFinding::UNRESOLVED_OPERATION, 'refund_operation:'.$operation->id, $repeatable
                    ? PaymentFinding::detail('refund_unanswered', ['provider' => PaymentFinding::providerName($operation->provider), 'count' => $this->settings->unknown_max_attempts])
                    : PaymentFinding::detail('refund_answer_lost', ['provider' => PaymentFinding::providerName($operation->provider)]), (int) $operation->amount_minor));

                continue;
            }

            DB::table('payment_operations')->where('id', $operation->id)->update(['attempt_count' => (int) $operation->attempt_count + 1, 'updated_at' => now()]);

            try {
                $status = $this->settlement->send((int) $operation->id, (string) $operation->provider_payment_id, (int) $operation->amount_minor, $provider, 'reconciliation');
            } catch (Throwable $exception) {
                // A network failure on one refund must not stop the others in this round (RD-S3-010); it stays unknown for the next one.
                report($exception);

                continue;
            }

            $resolved += $status === 'unknown' ? 0 : 1;
        }

        if ($resolved > 0) {
            $this->returns->closeConfirmedCardRefunds();
        }

        return $resolved;
    }
}
