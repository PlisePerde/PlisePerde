<?php

declare(strict_types=1);

namespace App\Services\Payments\Reconciliation;

use App\Data\Payments\PaymentFinding;
use App\Services\Payments\CapturedPayments;
use Illuminate\Support\Facades\DB;

/**
 * No capture gave back more than it collected (SPY-10), and no payment or refund stays unresolved for more than a day.
 */
final readonly class RefundCapacityCheck implements ReconciliationCheck
{
    private const int STALE_HOURS = 24;

    public function __construct(private CapturedPayments $captured) {}

    public function key(): string
    {
        return PaymentFinding::REFUND_CAPACITY;
    }

    public function differences(): array
    {
        $captures = DB::table('payment_operations as o')->join('payment_provider_effects as e', 'e.payment_operation_id', '=', 'o.id')
            ->where('o.kind', 'capture')->where('o.status', 'succeeded')->orderBy('o.id')->get(['o.id', 'e.amount_minor']);
        $findings = [];

        foreach ($captures as $capture) {
            $refunded = $this->captured->committed((int) $capture->id);

            if ($refunded > (int) $capture->amount_minor) {
                $findings[] = new PaymentFinding($this->key(), 'capture:'.$capture->id, PaymentFinding::detail('refund_exceeds'), (int) $capture->amount_minor, $refunded);
            }
        }

        $stale = DB::table('payment_operations')->whereIn('status', ['unknown', 'processing'])->where('updated_at', '<', now()->subHours(self::STALE_HOURS))->orderBy('id')->get(['id', 'kind', 'amount_minor']);

        foreach ($stale as $operation) {
            $findings[] = new PaymentFinding(PaymentFinding::UNRESOLVED_OPERATION, 'operation:'.$operation->id, PaymentFinding::detail('operation_stale', ['kind' => PaymentFinding::operationKindName($operation->kind), 'hours' => self::STALE_HOURS]), (int) $operation->amount_minor);
        }

        return ['checked' => $captures->count() + $stale->count(), 'findings' => $findings];
    }
}
