<?php

declare(strict_types=1);

namespace App\Data\Purchasing;

/**
 * What a receipt says besides the accepted quantities (SAT-14, SAT-15, SAT-17): the supplier's delivery note number, the
 * reason of an over-receipt or of receiving without an order, and the quantities refused at the door with why.
 */
final readonly class ReceiptDetails
{
    /**
     * @param  list<array{material: string, quantity: int, reason: string}>  $rejections
     */
    public function __construct(public ?string $deliveryNoteNumber = null, public ?string $reason = null, public array $rejections = []) {}

    public function hasReason(): bool
    {
        return $this->reason !== null && trim($this->reason) !== '';
    }

    /**
     * The text kept in `goods_receipts.note`; null when there is nothing to say.
     */
    public function note(): ?string
    {
        $parts = $this->hasReason() ? [(string) $this->reason] : [];

        foreach ($this->rejections as $rejection) {
            $parts[] = 'rejected '.$rejection['material'].' '.$rejection['quantity'].': '.$rejection['reason'];
        }

        return $parts === [] ? null : implode("\n", $parts);
    }
}
