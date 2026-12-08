<?php

declare(strict_types=1);

namespace App\Data\Inventory;

/**
 * The business document a stock movement comes from (STK-09): a goods receipt line, a production job or a return line.
 */
final readonly class MovementSource
{
    public function __construct(public ?int $goodsReceiptItemId = null, public ?int $productionJobId = null, public ?int $returnItemId = null) {}

    public static function goodsReceipt(int $goodsReceiptItemId): self
    {
        return new self(goodsReceiptItemId: $goodsReceiptItemId);
    }

    public static function productionJob(int $productionJobId): self
    {
        return new self(productionJobId: $productionJobId);
    }

    public static function returnItem(int $returnItemId): self
    {
        return new self(returnItemId: $returnItemId);
    }
}
