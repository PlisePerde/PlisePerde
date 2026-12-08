<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Settings\ProductionSettings;
use Illuminate\Support\Facades\DB;

/**
 * The workshop sheet data of one order line, derived from its resolved recipe (T-3.1.03): every cut size with its tolerance, the
 * hole positions along the width and the materials with their codes. Nothing here is typed by hand, so the sheet cannot drift from the
 * recipe; prices and personal data never enter it (ROL-02, ROL-03). Hole positions follow the hole count the recipe computes, spread
 * evenly from edge to edge (the workshop's real layout is Q-10; the count itself always comes from the recipe).
 */
final readonly class CutSheetBuilder
{
    private const string HOLE_COUNT = 'hole_count';

    public function __construct(private ProductionSettings $production) {}

    /**
     * @param  list<array{key: string, label: string|null, value: int}>  $outputs
     * @param  array<int|string, int>  $materials  material_id => quantity
     * @return array{outputs: list<array{key: string, label: string|null, value: int, tolerance_mm: int|null}>, holes_mm: list<int>, materials: list<array{code: string, name: string, unit: string, quantity: int}>}
     */
    public function build(int $widthMm, array $outputs, array $materials): array
    {
        $cuts = [];
        $holeCount = 0;

        foreach ($outputs as $output) {
            $isLength = str_ends_with($output['key'], '_length');
            $cuts[] = $output + ['tolerance_mm' => $isLength ? $this->production->cut_tolerance_mm : null];

            if ($output['key'] === self::HOLE_COUNT) {
                $holeCount = $output['value'];
            }
        }

        return ['outputs' => $cuts, 'holes_mm' => $this->holePositions($widthMm, $holeCount), 'materials' => $this->materialRows($materials)];
    }

    /**
     * @return list<int>
     */
    private function holePositions(int $widthMm, int $count): array
    {
        if ($count < 2) {
            return $count === 1 ? [intdiv($widthMm, 2)] : [];
        }

        return array_map(static fn (int $index): int => intdiv($index * $widthMm * 2 + ($count - 1), 2 * ($count - 1)), range(0, $count - 1));
    }

    /**
     * @param  array<int|string, int>  $materials
     * @return list<array{code: string, name: string, unit: string, quantity: int}>
     */
    private function materialRows(array $materials): array
    {
        if ($materials === []) {
            return [];
        }

        $rows = [];

        foreach (DB::table('materials')->whereIn('id', array_keys($materials))->orderBy('code_key')->get(['id', 'code_key', 'name', 'unit']) as $material) {
            $rows[] = ['code' => (string) $material->code_key, 'name' => (string) $material->name, 'unit' => (string) $material->unit, 'quantity' => (int) $materials[$material->id]];
        }

        return $rows;
    }
}
