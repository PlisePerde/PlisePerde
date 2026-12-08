<?php

declare(strict_types=1);

namespace App\Data\Documents;

/**
 * One of the four production sheet versions (DOK-22): prices shown or not × customer shown or not. A customer on a sheet
 * without prices is the packing version, which carries the name and the delivery province only (documents.md §3, ADR 0136).
 */
final readonly class ProductionSheetVersion
{
    public function __construct(public bool $withPrices = false, public bool $withCustomer = false) {}

    public function isPacking(): bool
    {
        return $this->withCustomer && ! $this->withPrices;
    }

    public function isOffice(): bool
    {
        return $this->withCustomer && $this->withPrices;
    }

    public function key(): string
    {
        return ($this->withPrices ? 'priced' : 'priceless').'_'.($this->withCustomer ? 'customer' : 'anonymous');
    }
}
