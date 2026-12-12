<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Models\Product;
use App\Settings\ProductionSettings;
use Illuminate\Support\Facades\DB;

/**
 * The size tolerance in force for an order line: the product's own, else the workshop default. Every quality screen quotes this very
 * figure; a hand-written checklist text writes the `:tolerance` placeholder instead of a number, so it never contradicts what the system
 * enforces (B-009, T5-v2-001).
 */
final readonly class SizeTolerance
{
    public const string PLACEHOLDER = ':tolerance';

    public function __construct(private ProductionSettings $production) {}

    public function forProduct(Product $product): int
    {
        return $product->tolerance_mm ?? $this->production->cut_tolerance_mm;
    }

    public function forOrderItem(int $orderItemId): int
    {
        $own = DB::table('order_items as i')->leftJoin('products as p', 'p.id', '=', 'i.product_id')->where('i.id', $orderItemId)->value('p.tolerance_mm');

        return (int) ($own ?? $this->production->cut_tolerance_mm);
    }

    /**
     * @param  array<array-key, string>  $texts
     * @return array<array-key, string>
     */
    public function fillAll(array $texts, int $orderItemId): array
    {
        $millimetres = (string) $this->forOrderItem($orderItemId);

        return array_map(static fn (string $text): string => str_replace(self::PLACEHOLDER, $millimetres, $text), $texts);
    }
}
