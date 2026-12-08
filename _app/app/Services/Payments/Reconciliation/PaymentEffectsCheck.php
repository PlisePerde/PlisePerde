<?php

declare(strict_types=1);

namespace App\Services\Payments\Reconciliation;

use App\Data\Payments\PaymentFinding;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Every succeeded money operation has its provider effect for the same amount (a card capture also carries the instalment fee),
 * in the currency of its order.
 */
final class PaymentEffectsCheck implements ReconciliationCheck
{
    public function key(): string
    {
        return PaymentFinding::PAYMENT_EFFECTS;
    }

    public function differences(): array
    {
        $operations = DB::table('payment_operations as o')
            ->join('payment_attempts as a', 'a.id', '=', 'o.payment_attempt_id')
            ->join('orders', 'orders.id', '=', 'a.order_id')
            ->leftJoin('payment_provider_effects as e', 'e.payment_operation_id', '=', 'o.id')
            ->where('o.status', 'succeeded')->whereIn('o.kind', ['capture', 'refund'])
            ->orderBy('o.id')
            ->get(['o.id', 'o.kind', 'o.amount_minor', 'a.installment_fee_minor', 'a.currency_code', 'orders.currency_code as order_currency', 'e.id as effect_id', 'e.amount_minor as effect_minor']);
        $findings = [];

        foreach ($operations as $operation) {
            $expected = (int) $operation->amount_minor + ($operation->kind === 'capture' ? (int) $operation->installment_fee_minor : 0);

            if ($operation->effect_id === null) {
                $findings[] = new PaymentFinding($this->key(), 'operation:'.$operation->id, PaymentFinding::detail('effect_missing', ['kind' => PaymentFinding::operationKindName($operation->kind)]), $expected);
            } elseif ((int) $operation->effect_minor !== $expected && (int) $operation->effect_minor !== (int) $operation->amount_minor) {
                $findings[] = new PaymentFinding($this->key(), 'operation:'.$operation->id, PaymentFinding::detail('effect_differs', ['kind' => PaymentFinding::operationKindName($operation->kind)]), $expected, (int) $operation->effect_minor);
            }

            if ($operation->currency_code !== $operation->order_currency) {
                $findings[] = new PaymentFinding($this->key(), 'attempt_currency:'.$operation->id, PaymentFinding::detail('attempt_currency'));
            }
        }

        return ['checked' => $operations->count(), 'findings' => [...$findings, ...$this->attemptsWithoutCapture()]];
    }

    /**
     * A succeeded attempt that has neither a succeeded capture operation (checked above) nor a recorded collection.
     *
     * @return list<PaymentFinding>
     */
    private function attemptsWithoutCapture(): array
    {
        $attempts = DB::table('payment_attempts as a')->where('a.status', 'succeeded')
            ->whereNotExists(static fn (Builder $capture) => $capture->selectRaw('1')->from('payment_operations as o')
                ->whereColumn('o.payment_attempt_id', 'a.id')->where('o.kind', 'capture')->where('o.status', 'succeeded'))
            ->whereNotExists(static fn (Builder $effect) => $effect->selectRaw('1')->from('payment_provider_effects as e')
                ->join('payment_operations as p', 'p.id', '=', 'e.payment_operation_id')
                ->whereColumn('p.payment_attempt_id', 'a.id')->whereIn('e.effect_kind', ['capture', 'manual_capture']))
            ->orderBy('a.id')->get(['a.id', 'a.amount_minor']);

        return array_values($attempts->map(fn (object $attempt): PaymentFinding => new PaymentFinding($this->key(), PaymentFinding::ATTEMPT_SUBJECT.$attempt->id, PaymentFinding::detail('capture_missing'), (int) $attempt->amount_minor))->all());
    }
}
