<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Settings\ServiceSettings;
use Illuminate\Support\Facades\DB;

/**
 * Whether an order includes installation by the shop's team: an installation service line or an installation visit (YRM-30).
 */
final readonly class FittedOrder
{
    public function __construct(private ServiceSettings $settings) {}

    public function is(int $orderId): bool
    {
        if (DB::table('appointments')->where('order_id', $orderId)->where('kind', 'installation')->where('status', '<>', 'cancelled')->exists()) {
            return true;
        }

        $product = $this->settings->installation_product_id;

        return $product !== null && DB::table('order_items')->where('order_id', $orderId)->where('product_id', $product)->exists();
    }
}
