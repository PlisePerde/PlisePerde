<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The carriers (KRG-01): five drivers and a plain Kargo without an API,, inactive until an admin sets zones and rates. Existing rows are never overwritten.
 */
final class ShippingCarrierSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const array CARRIERS = ['aras' => 'Aras Kargo', 'yurtici' => 'Yurtiçi Kargo', 'mng' => 'MNG Kargo', 'ups' => 'UPS', 'custom' => 'Özel Kargo', 'cargo' => 'Kargo'];

    public function run(): void
    {
        $order = 0;

        foreach (self::CARRIERS as $code => $name) {
            $order++;

            if (DB::table('shipping_carriers')->where('code_key', $code)->exists()) {
                continue;
            }

            DB::table('shipping_carriers')->insert(['code_key' => $code, 'name' => $name, 'is_active' => false, 'rounding' => 'ceil_integer', 'supports_cod' => false, 'tracking_method' => 'none', 'sort_order' => $order, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
