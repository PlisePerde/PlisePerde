<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class RefundNotAllowedException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'refund';

    public static function exceedsCapture(): self
    {
        return self::because('exceeds_capture', 'Refunds would exceed the captured amount.');
    }

    public static function exceedsLine(int $orderItemId): self
    {
        return self::because('exceeds_line', "IAD-36: refunds of order line {$orderItemId} would exceed what the line sold for.");
    }

    public static function justificationRequired(): self
    {
        return self::because('justification_required', 'IAD-35: returning a card payment by bank transfer needs a recorded reason.');
    }

    public static function payeeMismatch(): self
    {
        return self::because('payee_mismatch', 'IAD-30: the account holder is not the buyer of the order and no reason was recorded.');
    }

    public static function intentNotPending(): self
    {
        return self::because('intent_not_pending', 'This refund is not waiting to be sent any more.');
    }

    public static function amountOutOfRange(): self
    {
        return self::because('amount_out_of_range', 'The refund amount must be between zero and the money still collected.');
    }

    public static function alreadyRequested(): self
    {
        return self::because('already_requested', 'This refund was already requested; nothing was sent again.');
    }

    public static function noCapture(): self
    {
        return self::because('no_capture', 'The order has no confirmed capture to refund.');
    }
}
