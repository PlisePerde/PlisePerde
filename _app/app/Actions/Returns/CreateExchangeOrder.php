<?php

declare(strict_types=1);

namespace App\Actions\Returns;

use App\Actions\Orders\PlaceReplacementOrder;
use App\Contracts\PaymentProvider;
use App\Data\Pricing\PriceRequest;
use App\Data\Returns\ExchangeResult;
use App\Enums\PaymentMethod;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\ConfigurationHash;
use App\Services\Orders\OrderCustomerData;
use App\Services\Orders\ZeroTotalSettlement;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Returns\ReturnFault;
use App\Services\Returns\ReturnRefunds;
use App\Services\Returns\ReturnReview;
use Illuminate\Support\Facades\DB;

/**
 * Turns an inspected return into an exchange (IAD-55 to IAD-60). Technically it is the returned lines plus a new order: the
 * replacement is priced at today's prices through the same path as every staff order, tied to the old order by
 * `exchange_of_order_id`, and takes the returned lines' net value as a credit, so its total is what the customer still owes
 * (IAD-56). A zero total is settled at once; a replacement worth less hands the unused credit back as a refund (IAD-57); an
 * identical replacement of a defective line costs nothing whatever the price now is (IAD-58). No coupon or campaign moves over
 * (IAD-60) and the replacement ships at the seller's cost.
 */
final readonly class CreateExchangeOrder
{
    public function __construct(
        private PlaceReplacementOrder $placeOrder,
        private ReturnRefunds $refunds,
        private ReturnReview $review,
        private ZeroTotalSettlement $settlement,
        private OrderCustomerData $customers,
        private ConfigurationValidator $validator,
        private ConfigurationHash $hashes,
        private ReturnFault $fault,
    ) {}

    /**
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     */
    public function handle(string $returnPublicId, array $lines, PaymentMethod $method, User $actor, ?PaymentProvider $provider = null): ExchangeResult
    {
        if ($lines === []) {
            throw ReturnRequestException::exchangeWithoutReplacement();
        }

        $placed = DB::transaction(fn (): array => $this->place($returnPublicId, $lines, $method, $actor));
        ['order' => $order, 'excess' => $excess, 'identical' => $identical] = $placed;

        if ($excess > 0 && $provider instanceof PaymentProvider) {
            $this->refunds->refundExchangeExcess($returnPublicId, $this->refunds->shareOver($returnPublicId, $excess), $provider, $actor->id);
        }

        return new ExchangeResult($order->public_id, $order->total_minor, $excess, $identical);
    }

    /**
     * The state change of an exchange in one transaction, under a lock on the return so two staff members cannot exchange it twice.
     *
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     * @return array{order: Order, excess: int, identical: bool}
     */
    private function place(string $returnPublicId, array $lines, PaymentMethod $method, User $actor): array
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

        if ($return->status !== ReturnStatus::Inspected->value || $return->exchange_order_id !== null) {
            throw ReturnRequestException::exchangeNotAllowed((string) $return->status);
        }

        $original = Order::query()->findOrFail((int) $return->order_id);
        $creditGross = array_sum($this->refunds->lineAmounts($returnPublicId));
        $creditNet = array_sum($this->refunds->lineNetAmounts($returnPublicId));
        $identical = $this->fault->isSellers((int) $return->id, (string) $return->reason_code) && $this->isIdentical((int) $return->id, $lines);

        $order = $this->placeOrder->handle(
            $this->customers->of($original), $lines, $method, $actor,
            $original->id, $identical ? PHP_INT_MAX : $creditNet, zoneId: $original->zone_id,
        );

        if ($order->currency_code !== $original->currency_code) {
            throw ReturnRequestException::exchangeCurrencyMismatch((string) $original->currency_code, (string) $order->currency_code);
        }

        if ($original->user_id !== null) {
            // A member's exchange stays the member's; a guest's original leaves the link the order already got (the member who owns that address, if any).
            DB::table('orders')->where('id', $order->id)->update(['user_id' => $original->user_id]);
        }
        $excess = $identical || $creditNet === 0 ? 0 : $this->excess($creditGross, $creditNet, (int) $order->discount_minor);
        DB::table('returns')->where('id', $return->id)->update(['exchange_order_id' => $order->id, 'exchange_excess_minor' => $excess]);
        $this->review->move($returnPublicId, ReturnStatus::Exchanged->value, $actor->id);

        if ($order->total_minor === 0) {
            $this->settlement->settle($order, $actor, 'Exchange settled by the returned goods.');
        }

        return ['order' => $order, 'identical' => $identical, 'excess' => $excess];
    }

    /**
     * The part of the credit the replacement did not use, as a tax-included amount (IAD-57).
     */
    private function excess(int $creditGross, int $creditNet, int $usedNet): int
    {
        $unusedNet = max(0, $creditNet - $usedNet);

        return intdiv($creditGross * $unusedNet * 2 + $creditNet, 2 * $creditNet);
    }

    /**
     * Same product, variant, size, options and quantity as what came back (IAD-58); the configuration hash is the identity of a line (SCO-01).
     *
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     */
    private function isIdentical(int $returnId, array $lines): bool
    {
        $returned = DB::table('return_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->where('ri.return_id', $returnId)
            ->get(['oi.configuration_hash', 'ri.quantity'])
            ->map(static fn (object $row): string => $row->configuration_hash.':'.$row->quantity)->all();

        $replacement = array_map(fn (array $line): string => $this->hashes->of($this->validator->validate(new PriceRequest($line['product_id'], $line['variant_id'], $line['width_mm'], $line['height_mm'], $line['option_ids'], $line['quantity']))).':'.$line['quantity'], $lines);

        sort($returned);
        sort($replacement);

        return $returned === $replacement;
    }
}
