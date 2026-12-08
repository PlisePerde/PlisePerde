<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * One earlier price from the history: net, and the typed amount with VAT when it was typed that way (spec 062).
 */
final readonly class ReferenceAmount
{
    public function __construct(public int $netMinor, public ?int $enteredMinor = null) {}
}
