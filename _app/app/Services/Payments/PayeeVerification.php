<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Exceptions\Payments\RefundNotAllowedException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Returns\RefundAccounts;

/**
 * A bank refund goes to an account in the buyer's own name (return policy §4, IAD-30): the holder is one of the names on the
 * order. Paying anybody else is possible only with a written reason, which is kept on the refund and audited. Every manual bank
 * refund passes here, so no screen can skip it.
 */
final readonly class PayeeVerification
{
    public function __construct(private RefundAccounts $accounts, private AuditLogger $audit) {}

    /**
     * @return string|null the reason to store on the refund; null when the holder is the buyer
     *
     * @throws RefundNotAllowedException the holder is nobody on the order and no reason was written
     */
    public function verify(Order $order, string $payeeName, ?string $overrideReason, ?int $actorId): ?string
    {
        if ($this->accounts->matchesOrder($order->id, $payeeName)) {
            return null;
        }

        $reason = mb_substr(trim((string) $overrideReason), 0, 500);

        if ($reason === '') {
            throw RefundNotAllowedException::payeeMismatch();
        }

        $this->audit->record('payment', 'refund_payee_override', 'Bank refund to a holder that is not on the order', ['order' => $order->public_id, 'reason' => $reason], $order, $actorId === null ? null : User::query()->find($actorId));

        return $reason;
    }
}
