<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceVatDisplay;
use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * How each product lists its price and its tax class. Read once per request, so a grid of product cards costs one query.
 */
final readonly class ProductVatDisplays
{
    public function __construct(private RequestMemo $memo) {}

    public function of(int $productId): ?PriceVatDisplay
    {
        $own = $this->rows()[$productId]['display'] ?? null;

        return $own === null ? null : PriceVatDisplay::tryFrom($own);
    }

    public function taxClassOf(int $productId): ?int
    {
        return $this->rows()[$productId]['taxClass'] ?? null;
    }

    /**
     * @return array<int, array{display: string|null, taxClass: int}>
     */
    private function rows(): array
    {
        return $this->memo->remember('product-vat-displays', static function (): array {
            $rows = [];

            foreach (DB::table('products')->get(['id', 'price_vat_display', 'tax_class_id']) as $row) {
                $rows[(int) $row->id] = ['display' => $row->price_vat_display === null ? null : (string) $row->price_vat_display, 'taxClass' => (int) $row->tax_class_id];
            }

            return $rows;
        });
    }
}
