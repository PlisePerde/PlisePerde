<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Data\Payments\PaymentFinding;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The provider and order a finding's subject key points at. A subject is `<kind>:<id>`; a subject whose record cannot be found
 * keeps both empty rather than guessing.
 */
final class PaymentFindingContext
{
    /** Subject kinds whose id is a payment operation. */
    private const array OPERATION_SUBJECTS = ['operation', 'attempt_currency', 'capture', 'refund_operation'];

    /**
     * @return array{provider: string|null, order_id: int|null}
     */
    public function of(string $subjectKey): array
    {
        [$kind, $id] = array_pad(explode(':', $subjectKey, 2), 2, '');

        if (! ctype_digit($id)) {
            return ['provider' => null, 'order_id' => null];
        }

        $row = match (true) {
            $kind.':' === PaymentFinding::ATTEMPT_SUBJECT => $this->attempts()->where('a.id', (int) $id)->first(),
            in_array($kind, self::OPERATION_SUBJECTS, true) => $this->attempts()->join('payment_operations as o', 'o.payment_attempt_id', '=', 'a.id')->where('o.id', (int) $id)->first(),
            $kind === 'order' => $this->ofOrder((int) $id),
            $kind === 'event' => DB::table('payment_webhook_events')->where('id', (int) $id)->first(['provider']),
            default => null,
        };

        return [
            'provider' => isset($row->provider) ? (string) $row->provider : null,
            'order_id' => isset($row->order_id) ? (int) $row->order_id : null,
        ];
    }

    private function attempts(): Builder
    {
        return DB::table('payment_attempts as a')->select(['a.provider', 'a.order_id']);
    }

    /**
     * An order total difference names the order itself; the provider is the one of its latest collected payment.
     */
    private function ofOrder(int $orderId): ?stdClass
    {
        if (! DB::table('orders')->where('id', $orderId)->exists()) {
            return null;
        }

        $provider = DB::table('payment_attempts')->where('order_id', $orderId)->where('status', 'succeeded')->orderByDesc('id')->value('provider');

        return (object) ['provider' => $provider, 'order_id' => $orderId];
    }
}
