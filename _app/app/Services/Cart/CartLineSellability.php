<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Enums\ProductType;
use App\Enums\TaxMode;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Cache\RequestMemo;
use App\Services\Regions\CountryZones;
use Illuminate\Support\Facades\DB;

/**
 * Whether a product is sold in a zone (BLG-10): services are offered only where the shop sells domestically (docs
 * regions-currency-tax.md, zone table), and a product may be closed to a zone (`product_zone_exclusions`).
 */
final readonly class CartLineSellability
{
    public function __construct(private RequestMemo $memo, private CountryZones $countries) {}

    public function isSoldIn(Product $product, Zone $zone): bool
    {
        // The shop's own teams carry services out: only in its home country, and only where it sells domestically (SHB-13, HZM-05).
        if ($product->type === ProductType::Service && ($zone->tax_mode !== TaxMode::Domestic->value || ! $this->isHome($zone))) {
            return false;
        }

        return ! in_array($product->id, $this->excluded($zone->id), true);
    }

    private function isHome(Zone $zone): bool
    {
        $home = $this->countries->home();

        return ! $home instanceof Zone || $home->id === $zone->id;
    }

    /**
     * @return list<int>
     */
    private function excluded(int $zoneId): array
    {
        return $this->memo->remember('zone-exclusions:'.$zoneId, static fn (): array => array_values(DB::table('product_zone_exclusions')->where('zone_id', $zoneId)->pluck('product_id')->map(static fn (mixed $id): int => (int) $id)->all()));
    }
}
