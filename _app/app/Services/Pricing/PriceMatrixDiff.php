<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceMatrixStatus;
use App\Models\PriceMatrix;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What a draft price table changes against the version in force of the same family (FYT-20 preview and audit).
 */
final readonly class PriceMatrixDiff
{
    public function previousOf(PriceMatrix $matrix): ?PriceMatrix
    {
        $family = (string) preg_replace('/-v\d+$/', '', $matrix->code_key);

        return PriceMatrix::query()->where('product_id', $matrix->product_id)->where('status', PriceMatrixStatus::Active)->whereKeyNot($matrix->id)->inFamily($family)->first();
    }

    /**
     * @return array<string, int> "width x height" => amount
     */
    public function amounts(int $matrixId): array
    {
        return DB::table('price_matrix_cells')->where('price_matrix_id', $matrixId)->get(['width_max_mm', 'height_max_mm', 'amount_minor'])
            ->mapWithKeys(static fn (stdClass $cell): array => [self::key((int) $cell->width_max_mm, (int) $cell->height_max_mm) => (int) $cell->amount_minor])->all();
    }

    public static function key(int $widthMm, int $heightMm): string
    {
        return $widthMm.'x'.$heightMm;
    }

    /**
     * The biggest relative rise and fall among the cells both versions have, in basis points of the old amount.
     *
     * @return array{rise_bp: int, fall_bp: int}
     */
    public function largestChanges(PriceMatrix $matrix, ?PriceMatrix $previous): array
    {
        $new = $this->amounts($matrix->id);
        $old = $previous instanceof PriceMatrix ? $this->amounts($previous->id) : [];
        $rise = 0;
        $fall = 0;

        foreach (array_intersect_key($new, $old) as $key => $amount) {
            if ($old[$key] <= 0) {
                continue;
            }

            $change = intdiv(abs($amount - $old[$key]) * 10000, $old[$key]);

            if ($amount > $old[$key]) {
                $rise = max($rise, $change);
            } else {
                $fall = max($fall, $change);
            }
        }

        return ['rise_bp' => $rise, 'fall_bp' => $fall];
    }

    /**
     * @return array{rows: int, columns: int, changed: int, added: int, removed: int}
     */
    public function summary(PriceMatrix $matrix, ?PriceMatrix $previous): array
    {
        $new = $this->amounts($matrix->id);
        $old = $previous instanceof PriceMatrix ? $this->amounts($previous->id) : [];
        $cells = DB::table('price_matrix_cells')->where('price_matrix_id', $matrix->id);

        return [
            'rows' => (clone $cells)->distinct()->count('height_max_mm'),
            'columns' => (clone $cells)->distinct()->count('width_max_mm'),
            'changed' => count(array_filter(array_intersect_key($new, $old), static fn (int $amount, string $key): bool => $old[$key] !== $amount, ARRAY_FILTER_USE_BOTH)),
            'added' => count(array_diff_key($new, $old)),
            'removed' => count(array_diff_key($old, $new)),
        ];
    }
}
