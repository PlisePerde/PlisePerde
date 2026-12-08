<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

use RuntimeException;

final class PaymentNotAllowedException extends RuntimeException
{
    /** Keys of the staff-facing reasons (`payments_admin.cod.reasons.*`). */
    public const string REASON_NOT_PAYABLE = 'not_payable';

    public const string REASON_NOT_CASH_ON_DELIVERY = 'not_cash_on_delivery';

    public const string REASON_ALREADY_CONFIRMED = 'already_confirmed';

    public const string REASON_NOT_SHIPPED = 'not_shipped';

    public const string REASON_ALREADY_COLLECTED = 'already_collected';

    public const string REASON_AMOUNT_INVALID = 'amount_invalid';

    public const string REASON_NO_REFUSAL = 'no_refusal';

    public function __construct(string $message, private readonly string $reason = self::REASON_NOT_PAYABLE)
    {
        parent::__construct($message);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    public static function notCashOnDelivery(): self
    {
        return new self('The order is not paid on delivery.', self::REASON_NOT_CASH_ON_DELIVERY);
    }

    public static function alreadyConfirmed(): self
    {
        return new self('The order is already confirmed.', self::REASON_ALREADY_CONFIRMED);
    }

    public static function notShipped(): self
    {
        return new self('A delivery refusal needs a shipped order.', self::REASON_NOT_SHIPPED);
    }

    public static function alreadyCollected(): self
    {
        return new self('The money is already collected.', self::REASON_ALREADY_COLLECTED);
    }

    public static function collectionAmountInvalid(): self
    {
        return new self('The collected amount is not positive, or differs from the open amount without a note.', self::REASON_AMOUNT_INVALID);
    }

    public static function noRefusal(): self
    {
        return new self('The order carries no delivery refusal.', self::REASON_NO_REFUSAL);
    }

    public static function orderNotPayable(): self
    {
        return new self('The order is not waiting for payment.');
    }

    public static function unresolvedAttempt(): self
    {
        return new self('A previous payment attempt has no confirmed result yet.');
    }

    public static function noBankAccount(string $currency): self
    {
        return new self("No bank account is configured for {$currency}.");
    }

    public static function extensionOutOfRange(int $maxHours): self
    {
        return new self("A bank transfer deadline can be extended by 1 to {$maxHours} hours.");
    }

    public static function transferShort(): self
    {
        return new self('ODM-32: a transfer short of the order total cannot be approved.');
    }

    public static function balanceOutOfRange(): self
    {
        return new self('TD-008: the amount must be between 1 and the balance still owed on the deposit.');
    }

    public static function noOpenTransfer(): self
    {
        return new self('The order has no bank transfer that accepts a receipt.');
    }

    public static function tooManyReceipts(int $max): self
    {
        return new self("A bank transfer holds at most {$max} receipts.");
    }

    public static function receiptUnreadable(): self
    {
        return new self('The receipt file is not a readable image or PDF.');
    }
}
