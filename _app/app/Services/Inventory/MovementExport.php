<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Services\Localization\ShopClock;
use App\Services\Purchasing\MaterialCosting;
use App\Services\Reports\SpreadsheetText;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The listed ledger rows as a spreadsheet; the unit cost is written only for those who may see costs (AY-04).
 */
final readonly class MovementExport
{
    private const int CHUNK = 500;

    private const int COST_DECIMALS = 6;

    public function __construct(private ShopClock $clock) {}

    /**
     * @param  list<int>  $movementIds  in the order of the file
     */
    public function csv(array $movementIds, bool $withCost): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        fwrite($stream, "\u{FEFF}");
        $headings = ['when', 'code', 'name', 'unit', 'lot', 'reason', 'delta_on_hand', 'delta_on_hand_readable', 'delta_reserved', 'note', ...($withCost ? ['unit_cost'] : [])];
        fputcsv($stream, array_map(static fn (string $key): string => (string) __('order_ops.stock.export_columns.'.$key), $headings), ';', '"', '');

        foreach (array_chunk($movementIds, self::CHUNK) as $ids) {
            $rows = DB::table('inventory_movements as v')->join('materials as m', 'm.id', '=', 'v.material_id')->leftJoin('material_lots as t', 't.id', '=', 'v.material_lot_id')
                ->whereIn('v.id', $ids)->get(['v.id', 'v.occurred_at', 'm.code_key', 'm.name', 'm.unit', 't.lot_code', 'v.reason', 'v.delta_on_hand', 'v.delta_reserved', 'v.note', 'v.unit_cost_numerator_minor'])->keyBy('id');

            foreach ($ids as $id) {
                $row = $rows->get($id);

                if ($row === null) {
                    continue;
                }

                $cells = [$this->clock->panelDateTime((string) $row->occurred_at), (string) $row->code_key, (string) $row->name, (string) $row->unit, (string) $row->lot_code,
                    (string) __('admin.stock.reasons.'.$row->reason), (int) $row->delta_on_hand, $this->readable((int) $row->delta_on_hand, (string) $row->unit), (int) $row->delta_reserved, MovementNote::readable((string) $row->note)];

                if ($withCost) {
                    // The stored numerator is minor units per unit times the costing scale.
                    $cells[] = $row->unit_cost_numerator_minor === null ? '' : bcdiv((string) $row->unit_cost_numerator_minor, (string) MaterialCosting::SCALE, self::COST_DECIMALS);
                }

                fputcsv($stream, SpreadsheetText::row($cells), ';', '"', '');
            }
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * The change as the screens write it (m, m², pieces) beside the base-unit figure a machine reads (T2-SU-007).
     */
    private function readable(int $delta, string $unit): string
    {
        return ($delta < 0 ? '-' : '').MaterialQuantity::format(abs($delta), $unit);
    }
}
