<?php

declare(strict_types=1);

namespace App\Exceptions\Purchasing;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class PurchasingException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'purchasing';

    public static function overReceiptReasonRequired(): self
    {
        return self::because('over_receipt_reason_required', 'An over-receipt needs a written reason (SAT-17).');
    }

    public static function withoutOrderReasonRequired(): self
    {
        return self::because('without_order_reason_required', 'A receipt without a purchase order needs a written reason (SAT-14).');
    }

    public static function reversalReasonRequired(): self
    {
        return self::because('reversal_reason_required', 'Reversing a receipt needs a written reason.');
    }

    public static function receiptAlreadyReversed(): self
    {
        return self::because('receipt_already_reversed', 'This receipt was reversed already.');
    }

    public static function receiptNotReversible(): self
    {
        return self::because('receipt_not_reversible', 'The received stock is no longer free, so the receipt cannot be reversed (SAT-21).');
    }

    public static function supplierInactive(int $supplierId): self
    {
        return self::because('supplier_inactive', "Supplier {$supplierId} is not active; no new purchase order can be opened (SAT-02).");
    }

    public static function nothingToCancel(): self
    {
        return self::because('nothing_to_cancel', 'There is no open quantity to cancel on this purchase order.');
    }

    public static function noPrice(int $supplierId, int $materialId): self
    {
        return self::because('no_price', "Supplier {$supplierId} has no price for material {$materialId}.");
    }

    public static function overReceipt(int $orderItemId): self
    {
        return self::because('over_receipt', "Receipt for purchase order line {$orderItemId} exceeds the tolerance.");
    }

    public static function receiptWithoutOrderNotAllowed(): self
    {
        return self::because('receipt_without_order_not_allowed', 'A receipt without a purchase order needs the receive-without-PO permission.');
    }

    public static function lotRequired(int $materialId): self
    {
        return self::because('lot_required', "Material {$materialId} is lot tracked and needs a lot code.");
    }

    public static function orderNotReceivable(string $status): self
    {
        return self::because('order_not_receivable', "A purchase order that is {$status} cannot receive goods.");
    }

    public static function noExchangeRate(string $currency): self
    {
        return self::because('no_exchange_rate', "There is no current {$currency} exchange rate for the receipt.");
    }

    public static function emptyOrder(): self
    {
        return self::because('empty_order', 'A purchase order needs at least one line.');
    }

    public static function orderQuantityInvalid(int $materialId): self
    {
        return self::because('order_quantity_invalid', "An order line for material {$materialId} needs a quantity above zero.");
    }

    public static function orderNotDraft(string $status): self
    {
        return self::because('order_not_draft', "A purchase order that is {$status} cannot be sent.");
    }

    public static function numberFormatWithoutSequence(string $format): self
    {
        return self::because('number_format_without_sequence', "The purchase order number format \"{$format}\" has no {SEQ4} placeholder, so numbers could not be unique.");
    }

    public static function receiptQuantityInvalid(int $materialId): self
    {
        return self::because('receipt_quantity_invalid', "A receipt line for material {$materialId} needs a quantity above zero.");
    }

    public static function receiptLineMismatch(int $orderItemId): self
    {
        return self::because('receipt_line_mismatch', "Receipt line does not match purchase order item {$orderItemId}: the material or the supplier differs.");
    }

    public static function receiptKeyReused(string $receiptKey): self
    {
        return self::because('receipt_key_reused', "The receipt key {$receiptKey} was already used for a receipt with other lines or another supplier.");
    }
}
