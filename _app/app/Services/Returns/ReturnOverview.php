<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Enums\ReturnTransitionReason;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Orders\OrderLinks;
use App\ValueObjects\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * A return as the customer reads it (§2 table, IAD-24): where it stands, its history, the shop's note, the carrier code while
 * the parcel is awaited, the refund paid and the exchange order made.
 */
final readonly class ReturnOverview
{
    public function __construct(private ReturnHistory $history, private MoneyFormatter $formatter, private ShopClock $clock, private OrderLinks $links) {}

    /**
     * @return array{status: string, note: string|null, code: string|null, timeline: list<array{at: string, status: string}>, refunded: string|null, exchange_url: string|null, proof: string|null, account: string|null}
     */
    public function for(stdClass $return, string $locale): array
    {
        $status = (string) $return->status;
        $steps = $this->history->of((int) $return->id);
        $refunded = (int) DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')->where('r.return_id', $return->id)->where('o.status', 'succeeded')->sum('r.amount_minor');
        $exchange = $return->exchange_order_id === null ? null : Order::query()->find($return->exchange_order_id);

        return [
            'status' => (string) __('customer.returns.statuses.'.$this->statusKey($status, $steps === [] ? null : $steps[count($steps) - 1]['reason']), [], $locale),
            'note' => in_array($status, [ReturnStatus::InfoRequested->value, ReturnStatus::Rejected->value], true) ? $this->history->customerNote((int) $return->id) : null,
            'code' => $status === ReturnStatus::AwaitingShipment->value ? $return->return_shipping_code : null,
            'timeline' => array_map(fn (array $step): array => ['at' => $this->clock->longDateTime($step['at'], $locale), 'status' => (string) __('customer.returns.statuses.'.$this->statusKey($step['to'], $step['reason']), [], $locale)], $steps),
            'refunded' => $refunded > 0 ? (string) __('returns.page.refunded', ['amount' => $this->money((int) $return->order_id, $refunded, $locale)], $locale) : null,
            'exchange_url' => $exchange instanceof Order ? $this->links->signed($exchange) : null,
            'proof' => $return->shipment_proof_reference === null ? null : (string) __('consumer_rights.proof.recorded', ['reference' => (string) $return->shipment_proof_reference], $locale),
            'account' => $return->refund_account_iban_last4 === null ? null : (string) __('returns.page.iban_current', ['iban' => '**** '.$return->refund_account_iban_last4], $locale),
        ];
    }

    /**
     * A request resolved without a pick-up never held a parcel, so it must not read as "received" (TD-187); the state machine still
     * passes through `received` so the inspection and the refund steps stay the same.
     */
    private function statusKey(string $status, ?string $reason): string
    {
        return $status === ReturnStatus::Received->value && $reason === ReturnTransitionReason::ResolvedWithoutPickup->value ? ReturnTransitionReason::ResolvedWithoutPickup->value : $status;
    }

    private function money(int $orderId, int $minor, string $locale): string
    {
        $order = DB::table('orders')->where('id', $orderId)->first(['currency_code', 'currency_exponent']);

        return $order === null ? '' : $this->formatter->format(Money::ofMinor($minor, (string) $order->currency_code, (int) $order->currency_exponent), $locale);
    }

    /**
     * The newest requests of an order, for its order page.
     *
     * @return Collection<int, stdClass> `returns` rows
     */
    public function recentRows(int $orderId, int $limit): Collection
    {
        return DB::table('returns')->where('order_id', $orderId)->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * One request, only when it belongs to the order.
     */
    public function rowOfOrder(string $publicId, int $orderId): ?stdClass
    {
        return DB::table('returns')->where('public_id', $publicId)->where('order_id', $orderId)->first();
    }

    /**
     * Where the confirmations about the order go.
     */
    public function contactEmail(int $orderId): ?string
    {
        $email = DB::table('order_contacts')->where('order_id', $orderId)->value('email');

        return is_string($email) && $email !== '' ? $email : null;
    }
}
