<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The amounts of a campaign typed per currency (`promotion_amounts`, KMP-05, KMP-12): minor units of that currency.
 */
final readonly class PromotionAmounts
{
    /**
     * @return list<array{currency_code: string, amount_minor: int|null, min_subtotal_minor: int|null, max_subtotal_minor: int|null}>
     */
    public function all(int $promotionId): array
    {
        return array_values(DB::table('promotion_amounts')->where('promotion_id', $promotionId)->orderBy('currency_code')->get()
            ->map(static fn (stdClass $row): array => [
                'currency_code' => (string) $row->currency_code,
                'amount_minor' => $row->amount_minor === null ? null : (int) $row->amount_minor,
                'min_subtotal_minor' => $row->min_subtotal_minor === null ? null : (int) $row->min_subtotal_minor,
                'max_subtotal_minor' => $row->max_subtotal_minor === null ? null : (int) $row->max_subtotal_minor,
            ])->all());
    }

    /**
     * @param  list<array{currency_code: string, amount_minor: int|null, min_subtotal_minor: int|null, max_subtotal_minor: int|null}>  $rows
     */
    public function replace(int $promotionId, array $rows): void
    {
        DB::table('promotion_amounts')->where('promotion_id', $promotionId)->delete();

        if ($rows !== []) {
            DB::table('promotion_amounts')->insert(array_map(static fn (array $row): array => ['promotion_id' => $promotionId] + $row, $rows));
        }
    }
}
