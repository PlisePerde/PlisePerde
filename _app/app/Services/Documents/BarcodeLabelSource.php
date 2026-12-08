<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Order;
use App\Services\Localization\SizeFormatter;
use App\Settings\DocumentSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Where barcode labels come from: the lines of an order (package labels, read from the order snapshot so a later catalogue change does not alter them; DOK-13).
 */
final readonly class BarcodeLabelSource
{
    public function __construct(private DocumentSettings $documents, private SizeFormatter $sizes) {}

    /**
     * @return non-empty-list<BarcodeLabel>
     */
    public function forOrder(Order $order): array
    {
        $labels = array_values(DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')
            ->get(['sku_snapshot', 'product_title_snapshot', 'width_mm', 'height_mm', 'quantity'])
            ->map(fn (object $item): BarcodeLabel => new BarcodeLabel(
                (string) $item->sku_snapshot,
                (string) $item->product_title_snapshot,
                $item->width_mm === null ? null : $this->sizes->millimetreSize((int) $item->width_mm, (int) $item->height_mm, $this->documents->internal_locale),
                (int) $item->quantity,
            ))->all());

        if ($labels === []) {
            throw new RuntimeException('The order has no line.');
        }

        return $labels;
    }
}
