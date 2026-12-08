<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceSheetText;
use App\Exceptions\Pricing\PriceMatrixImportException;
use Illuminate\Support\Facades\Lang;

/**
 * The refused rows of a price table as staff read them: "C4: at most two decimals" for a file, "line 3: …" for pasted text.
 */
final class PriceImportProblems
{
    private const int SHOWN = 8;

    public function describe(PriceMatrixImportException $exception, ?PriceSheetText $sheet): string
    {
        return collect($exception->problems)->map(static function (array $problem) use ($sheet): string {
            $cell = $sheet?->cellOf($problem['line'], $problem['part'] ?? null);
            $place = $cell !== null ? $cell.': ' : ($problem['line'] === null ? '' : __('admin.price_table.line', ['line' => $problem['line']]).': ');

            $values = $problem['values'] ?? [];

            return $place.(Lang::has('admin.price_table.problems.'.$problem['code']) ? __('admin.price_table.problems.'.$problem['code'], $values) : __('price_table_import.problems.'.$problem['code'], $values));
        })->take(self::SHOWN)->implode("\n");
    }
}
