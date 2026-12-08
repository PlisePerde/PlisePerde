<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\ProductVariant;
use App\Services\Catalog\CatalogOrder;

/**
 * A stock code that is written, retired or removed moves its product to the right place in the lists.
 */
final readonly class CatalogOrderObserver
{
    public function __construct(private CatalogOrder $order) {}

    // `created` and `updated`, not `saved`: the new place is written before the price observer works out the new price.
    public function created(ProductVariant $variant): void
    {
        $this->order->refresh((int) $variant->product_id);
    }

    public function updated(ProductVariant $variant): void
    {
        if ($variant->wasChanged(['sku_key', 'status', 'product_id'])) {
            $this->order->refresh((int) $variant->product_id);
        }
    }

    public function deleted(ProductVariant $variant): void
    {
        $this->order->refresh((int) $variant->product_id);
    }
}
