<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Contracts\PaymentProvider;
use App\Exceptions\Payments\RefundNotAllowedException;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Services\Payments\ManualBankRefund;
use App\Services\Payments\RefundService;
use App\Services\Pricing\Allocation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Money for an inspected return. The amount is each returned line's share of its stored gross total (ReturnShares, IAD-39),
 * never more than the line (IAD-36), plus the outbound delivery cost when staff decided it (IAD-40); card orders refund through the provider on the original capture (IAD-31), bank transfer orders are
 * paid out by hand to a validated IBAN that is stored encrypted and shown masked (IAD-27…IAD-29, IAD-33).
 */
final readonly class ReturnRefunds
{
    public function __construct(private RefundService $cardRefunds, private IbanValidator $ibans, private ReturnReview $review, private ManualBankRefund $manualRefunds, private ReturnShares $shares, private RefundAccounts $accounts, private ReturnRefundDeduction $deduction) {}

    /**
     * @return array<int, int> order_item_id => refundable gross amount in minor units
     */
    public function lineAmounts(string $returnPublicId): array
    {
        return $this->shares->lines($this->returnId($returnPublicId), 'total_minor');
    }

    /**
     * What the money step pays back per line: the line value less the deduction staff agreed (TD-229). An exchange credit uses the
     * full line value (lineAmounts), because nothing is deducted from goods that are replaced.
     *
     * @return array<int, int> order_item_id => gross amount in minor units
     */
    public function payableLineAmounts(string $returnPublicId): array
    {
        $returnId = $this->returnId($returnPublicId);

        return $this->deduction->apply($this->shares->lines($returnId, 'total_minor'), (int) DB::table('returns')->where('id', $returnId)->value('refund_deduction_minor'));
    }

    /**
     * What the returned lines were worth before tax: the credit an exchange order takes off its own net.
     *
     * @return array<int, int> order_item_id => net amount in minor units
     */
    public function lineNetAmounts(string $returnPublicId): array
    {
        return $this->shares->lines($this->returnId($returnPublicId), 'net_minor');
    }

    /**
     * Everything the money step pays back: the returned lines and, when staff decided so, the outbound delivery cost (IAD-40).
     */
    public function amountDue(string $returnPublicId, ?bool $refundOutbound = null): int
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();

        return array_sum($this->payableLineAmounts($returnPublicId)) + $this->shares->shipping($return, $refundOutbound)->grossMinor;
    }

    /**
     * Pays back the part of an exchange credit the replacement did not use (IAD-57). The return is already `exchanged`, so no
     * review step moves; the refund is tied to the return and capped by the capture like any other (IAD-36).
     *
     * @param  array<int, int>  $amounts  order_item_id => amount to pay back
     */
    public function refundExchangeExcess(string $returnPublicId, array $amounts, PaymentProvider $provider, ?int $actorId, ?string $operationKey = null): string
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();
        $order = Order::query()->findOrFail((int) $return->order_id);

        // The return link is written with the refund row itself: a crash between the two can no longer leave a refund without its return.
        return $this->cardRefunds->refund($order, $provider, array_sum($amounts), 'return', $amounts, $actorId, (int) $return->id, operationKey: $operationKey);
    }

    /**
     * The key of the next excess refund of this return: the refunds already tied to it are part of it, so two presses that read
     * the same state ask for the same key and the second finds the first (the provider is never asked twice), while a refund sent
     * after another one gets a new key. Read it BEFORE `pendingExchangeExcess`.
     */
    public function exchangeExcessKey(string $returnPublicId): string
    {
        $returnId = $this->returnId($returnPublicId);

        return 'exchange_excess:'.$returnId.':'.DB::table('refunds')->where('return_id', $returnId)->count();
    }

    /**
     * Spreads an amount over the returned lines in proportion to what each was worth.
     *
     * @return array<int, int> order_item_id => amount
     */
    public function shareOver(string $returnPublicId, int $amount): array
    {
        $gross = $this->lineAmounts($returnPublicId);

        return array_combine(array_keys($gross), Allocation::byRatios($amount, array_values($gross)));
    }

    /**
     * What of an exchange's unused credit is still not paid back: the recorded excess less every refund tied to the return.
     */
    public function pendingExchangeExcess(string $returnPublicId): int
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();

        return max(0, (int) $return->exchange_excess_minor - (int) $this->paidBack()->where('r.return_id', $return->id)->sum('r.amount_minor'));
    }

    /**
     * Narrows a query on `returns` to exchanges whose unused credit is not fully paid back, for the staff queue (IAD-57).
     *
     * @param  Builder  $returns  a query whose base table is `returns`
     */
    public function whereExcessPending(Builder $returns): Builder
    {
        $paid = $this->paidBack()->whereColumn('r.return_id', 'returns.id')->selectRaw('coalesce(sum(r.amount_minor), 0)');

        return $returns->where('returns.exchange_excess_minor', '>', 0)->where('returns.exchange_excess_minor', '>', $paid);
    }

    /**
     * Refunds that are paid or may still be paid. A refund the provider refused counts for nothing, so its credit stays open and can
     * be sent again.
     */
    private function paidBack(): Builder
    {
        return DB::table('refunds as r')->leftJoin('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where(static fn (Builder $query) => $query->whereNull('o.id')->orWhereIn('o.status', RefundService::COMMITTED_STATUSES));
    }

    private function returnId(string $returnPublicId): int
    {
        return (int) DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail(['id'])->id;
    }

    /**
     * Refunds a card payment through its provider. The return moves refund_pending -> refunded only when the provider confirmed.
     */
    public function refundToCard(string $returnPublicId, PaymentProvider $provider, ?int $actorId): string
    {
        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();
        $order = Order::query()->findOrFail((int) $return->order_id);
        $amounts = $this->payableLineAmounts($returnPublicId);
        $shipping = $this->shares->shipping($return);

        $this->enterRefundPending($return, $actorId);
        $refundId = $this->cardRefunds->refund($order, $provider, array_sum($amounts) + $shipping->grossMinor, 'return', $amounts, $actorId, (int) $return->id, $this->shares->quantities((int) $return->id), $shipping);

        $confirmed = DB::table('refunds as r')->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')->where('r.public_id', $refundId)->value('o.status') === 'succeeded';

        if ($confirmed) {
            $this->review->move($returnPublicId, 'refunded', $actorId);
        }

        return $refundId;
    }

    /**
     * Closes the money step of returns whose card refund was confirmed after the first answer was lost (the reconciler calls this).
     *
     * @return int number of returns moved to refunded
     */
    public function closeConfirmedCardRefunds(): int
    {
        $publicIds = DB::table('returns as t')
            ->join('refunds as r', 'r.return_id', '=', 't.id')
            ->join('payment_operations as o', 'o.id', '=', 'r.refund_operation_id')
            ->where('t.status', 'refund_pending')->where('r.method', 'provider_api')->where('o.status', 'succeeded')
            ->pluck('t.public_id');

        $closed = 0;

        foreach ($publicIds as $publicId) {
            try {
                $this->review->move((string) $publicId, 'refunded');
                $closed++;
            } catch (Throwable $exception) {
                // One return that cannot move (or whose mail fails) must not stop the others; the next run takes it again.
                report($exception);
            }
        }

        return $closed;
    }

    /**
     * A failed attempt leaves the return in refund_pending; the next attempt continues from there instead of moving again.
     */
    private function enterRefundPending(\stdClass $return, ?int $actorId): void
    {
        $this->shares->settleOutboundDefault($return);

        if ($return->status !== 'refund_pending') {
            $this->review->move((string) $return->public_id, 'refund_pending', $actorId);
        }
    }

    /**
     * Records a manual bank transfer refund after the operator sent the money. The IBAN must pass ISO 13616.
     */
    public function recordManualRefund(string $returnPublicId, string $iban, string $payeeName, ?int $actorId, ?string $bankReference = null, ?string $fallbackReason = null, ?string $payeeOverrideReason = null): string
    {
        if (! $this->ibans->isValid($iban) || trim($payeeName) === '') {
            throw ReturnRequestException::invalidRefundAccount();
        }

        $return = DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail();
        $amounts = $this->payableLineAmounts($returnPublicId);
        $shipping = $this->shares->shipping($return);
        $normalized = $this->ibans->normalize($iban);

        // Checked before the request moves: a refused holder leaves it where it was.
        if (! $this->accounts->matchesOrder((int) $return->order_id, $payeeName) && trim((string) $payeeOverrideReason) === '') {
            throw RefundNotAllowedException::payeeMismatch();
        }

        $this->enterRefundPending($return, $actorId);

        $refundId = DB::transaction(function () use ($return, $amounts, $shipping, $normalized, $payeeName, $actorId, $bankReference, $fallbackReason, $payeeOverrideReason): string {
            $order = Order::query()->findOrFail((int) $return->order_id);

            try {
                return $this->manualRefunds->record($order, array_sum($amounts) + $shipping->grossMinor, 'return', $normalized, $payeeName, $actorId, (int) $return->id, $amounts, bankReference: $bankReference, fallbackReason: $fallbackReason, quantities: $this->shares->quantities((int) $return->id), shipping: $shipping, payeeOverrideReason: $payeeOverrideReason);
            } catch (RefundNotAllowedException $exception) {
                // A missing fallback reason is asked for again; the other refusals mean the money is not there to give back.
                if (in_array($exception->reason, ['justification_required', 'payee_mismatch'], true)) {
                    throw $exception;
                }

                throw ReturnRequestException::notAllowed($exception->reason === 'no_capture' ? 'unpaid' : 'refunded', 'refund');
            }
        });

        $this->review->move($returnPublicId, 'refunded', $actorId);

        return $refundId;
    }

    /**
     * Masked form for lists: country, check digits and the last four characters only (IAD-29).
     */
    public function mask(string $iban): string
    {
        $normalized = $this->ibans->normalize($iban);

        return substr($normalized, 0, 4).str_repeat('*', max(0, strlen($normalized) - 8)).substr($normalized, -4);
    }

    /**
     * The same form written in groups of four, as screens show it: "TR33 **** **** **** **** **13 26".
     */
    public function maskedForDisplay(string $iban): string
    {
        return trim(chunk_split($this->mask($iban), 4, ' '));
    }
}
