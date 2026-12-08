<?php

declare(strict_types=1);

namespace App\Exceptions\Cart;

use RuntimeException;

/**
 * A fabric sample cannot be added; the message is the customer-facing text from lang/{locale}/sample.php (KAT-31, KAT-32).
 */
final class SampleOrderException extends RuntimeException
{
    public const string DISABLED = 'disabled';

    public const string UNKNOWN_FABRIC = 'unknown_fabric';

    public const string ALREADY_IN_CART = 'already_in_cart';

    public const string LIMIT_REACHED = 'limit_reached';

    public function __construct(public readonly string $reason, int $max = 0)
    {
        parent::__construct((string) __('sample.errors.'.$reason, ['max' => $max]));
    }
}
