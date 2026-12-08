<?php

declare(strict_types=1);

namespace App\Data\Returns;

/**
 * The outbound delivery cost paid back with a refund, with the tax inside it (`refunds.shipping_refund_minor`, IAD-40).
 */
final readonly class ShippingRefund
{
    public function __construct(public int $grossMinor = 0, public int $taxMinor = 0) {}
}
