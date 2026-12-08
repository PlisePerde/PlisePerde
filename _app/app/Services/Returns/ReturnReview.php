<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Actions\Returns\CreateReturnRequest;
use App\Enums\ReturnStatus;
use App\Enums\ReturnTransitionReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Services\Outbox\Outbox;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Review path of a return request (docs/03-domain/returns-warranty.md §2). A move locks the order row first, the same root the
 * refund, cancellation and shipment paths lock (IAD-37), then the return, and uses a conditional update on status and version;
 * rejecting or asking for information needs a note the customer will see (IAD-24); skipping the physical pick-up needs the
 * special permission, passed by the caller as a flag, and a note (IAD-26). Every step is recorded with its reason code
 * (IAD-23) and announced to the customer through the outbox.
 */
final readonly class ReturnReview
{
    public function __construct(private ReturnHistory $history, private Outbox $outbox, private ReturnShipmentProof $proof) {}

    /**
     * @param  string|null  $carrierCode  the return code the carrier issued, typed by staff (IAD-45); without one the shop makes its own (ADR 0134)
     */
    public function move(string $publicId, string $to, ?int $actorId = null, ?string $note = null, bool $mayResolveWithoutPickup = false, ?string $carrierCode = null): void
    {
        DB::transaction(function () use ($publicId, $to, $actorId, $note, $mayResolveWithoutPickup, $carrierCode): void {
            $orderId = (int) DB::table('returns')->where('public_id', $publicId)->firstOrFail(['order_id'])->order_id;
            DB::table('orders')->where('id', $orderId)->lockForUpdate()->value('id');
            $return = DB::table('returns')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            $from = ReturnStatus::tryFrom((string) $return->status);
            $target = ReturnStatus::tryFrom($to);

            if ($from === null || $target === null || ! in_array($target, $from->moves(), true)) {
                throw ReturnRequestException::notAllowed((string) $return->status, $to);
            }

            $blank = $note === null || trim($note) === '';

            if (($target->needsNote() || ($from === ReturnStatus::Approved && $target === ReturnStatus::Received)) && $blank) {
                throw ReturnRequestException::noteRequired();
            }

            if ($from === ReturnStatus::Approved && $target === ReturnStatus::Received && ! $mayResolveWithoutPickup) {
                throw ReturnRequestException::notAllowed('approved', 'received');
            }

            if ($from === ReturnStatus::AwaitingShipment && $target === ReturnStatus::RefundPending && ! $this->proof->opensRefund($return)) {
                throw ReturnRequestException::notAllowed($from->value, $target->value);
            }

            $changed = DB::table('returns')->where('id', $return->id)->where('version', $return->version)->update([
                'return_shipping_code' => $target === ReturnStatus::AwaitingShipment ? $this->shippingCode($return->return_shipping_code, $carrierCode) : $return->return_shipping_code,
                'status' => $to,
                'closed_at' => $target === ReturnStatus::Closed ? now() : null,
                'version' => (int) $return->version + 1,
                'updated_at' => now(),
            ]);

            if ($changed !== 1) {
                throw ReturnRequestException::notAllowed((string) $return->status, $to);
            }

            $this->history->record((int) $return->id, $from, $target, ReturnTransitionReason::for($from, $target), $actorId, $note);
            $this->outbox->publish(CreateReturnRequest::STATUS_TOPIC, 'return:'.$publicId, ['v' => 1, 'return_public_id' => $publicId, 'to' => $to], (int) $return->version + 1);
        });

        if ($to === ReturnStatus::Refunded->value) {
            try {
                app(RefundNotice::class)->send($publicId);
            } catch (Throwable $exception) {
                // The return is already refunded; a mail failure is reported, never allowed to break the caller's loop.
                report($exception);
            }
        }
    }

    /**
     * The code the customer hands over at the carrier counter (returns-warranty.md §2, IAD-45): the carrier's code when staff
     * typed one, otherwise the code made once when the request waits for its parcel (digits only, unique).
     */
    private function shippingCode(?string $current, ?string $carrierCode): string
    {
        if ($carrierCode !== null && trim($carrierCode) !== '') {
            return trim($carrierCode);
        }

        if ($current !== null) {
            return $current;
        }

        $digits = config()->integer('store.return_shipping_code_digits');

        do {
            $code = config()->string('store.return_shipping_code_prefix').'-'.str_pad((string) random_int(0, (10 ** $digits) - 1), $digits, '0', STR_PAD_LEFT);
        } while (DB::table('returns')->where('return_shipping_code', $code)->exists());

        return $code;
    }
}
