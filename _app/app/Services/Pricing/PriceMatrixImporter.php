<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceMatrixStatus;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

/**
 * Reads a pasted price table (FYT-20, FYT-21): one cell per line, `width_mm;height_mm;amount`. Everything is read as text and turned
 * into minor units without a float; width and height are whole millimetres, the amount has at most two decimals and is never
 * negative, no cell is empty or repeated, the steps only go up, and the grid is complete (every width step has every height step). The result is a new
 * draft matrix; an existing table is never touched, and a table with any problem writes nothing.
 */
final class PriceMatrixImporter
{
    private const int MAX_MM = 100000;

    /**
     * @return list<array{width: int, height: int, amount: int}>
     *
     * @throws PriceMatrixImportException
     */
    public function parse(string $text): array
    {
        $problems = [];
        $cells = [];
        $seen = [];
        $lastWidth = [];
        $lastHeight = [];

        foreach (preg_split('/\R/', rtrim($text)) ?: [] as $number => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = array_map(trim(...), preg_split('/[;\t]/', $line) ?: []);

            if (count($parts) !== 3 || in_array('', $parts, true)) {
                $problems[] = ['line' => $number + 1, 'code' => 'empty_or_incomplete'];

                continue;
            }

            [$width, $height, $amount] = $parts;

            if (preg_match('/^[1-9]\d{0,5}$/', $width) !== 1 || preg_match('/^[1-9]\d{0,5}$/', $height) !== 1 || (int) $width > self::MAX_MM || (int) $height > self::MAX_MM) {
                $problems[] = ['line' => $number + 1, 'code' => 'bad_size', 'part' => preg_match('/^[1-9]\d{0,5}$/', $width) !== 1 || (int) $width > self::MAX_MM ? 'width' : 'height', 'values' => ['max' => (string) Number::format(self::MAX_MM, locale: app()->getLocale())]];

                continue;
            }

            if (str_starts_with($amount, '-')) {
                $problems[] = ['line' => $number + 1, 'code' => 'negative', 'part' => 'amount'];

                continue;
            }

            $minor = $this->toMinor($amount);

            if ($minor === null) {
                $problems[] = ['line' => $number + 1, 'code' => 'bad_amount', 'part' => 'amount'];

                continue;
            }

            if (isset($seen[$width.'x'.$height])) {
                $problems[] = ['line' => $number + 1, 'code' => 'duplicate'];

                continue;
            }

            // FYT-21: the steps of each row and column only go up, in the order they are written.
            $step = ($lastHeight[(int) $width] ?? 0) >= (int) $height ? 'height' : (($lastWidth[(int) $height] ?? 0) >= (int) $width ? 'width' : null);

            if ($step !== null) {
                $problems[] = ['line' => $number + 1, 'code' => 'descending_step', 'part' => $step];

                continue;
            }

            $lastHeight[(int) $width] = (int) $height;
            $lastWidth[(int) $height] = (int) $width;
            $seen[$width.'x'.$height] = true;
            $cells[] = ['width' => (int) $width, 'height' => (int) $height, 'amount' => $minor];
        }

        if ($cells === [] && $problems === []) {
            $problems[] = ['line' => null, 'code' => 'no_cells'];
        }

        $problems = [...$problems, ...$this->gridProblems($cells)];

        if ($problems !== []) {
            throw new PriceMatrixImportException($problems);
        }

        return $cells;
    }

    /**
     * Writes a new draft matrix with the cells; the product's current default is untouched until it is activated.
     *
     * @throws PriceMatrixImportException
     */
    public function createDraft(Product $product, string $name, string $family, string $text, User $by, ?string $sourceName = null): PriceMatrix
    {
        $cells = $this->parse($text);

        return DB::transaction(function () use ($product, $name, $family, $cells, $by, $sourceName): PriceMatrix {
            $version = 1 + $this->highestVersion($product, $family);
            $matrix = new PriceMatrix(['product_id' => $product->id, 'code_key' => $family.'-v'.$version, 'name' => $name, 'status' => PriceMatrixStatus::Draft, 'imported_at' => now(), 'imported_by_user_id' => $by->id, 'source_file_name' => $sourceName]);
            $matrix->save();

            DB::table('price_matrix_cells')->insert(array_map(static fn (array $cell): array => ['price_matrix_id' => $matrix->id, 'width_max_mm' => $cell['width'], 'height_max_mm' => $cell['height'], 'amount_minor' => $cell['amount']], $cells));

            return $matrix;
        });
    }

    /**
     * The highest "-vN" taken in the family (a count would reuse a number after a version was removed). A parallel import loses at the
     * unique key (product, code) instead of writing a second version.
     */
    private function highestVersion(Product $product, string $family): int
    {
        $highest = 0;

        foreach (PriceMatrix::query()->where('product_id', $product->id)->inFamily($family)->lockForUpdate()->pluck('code_key') as $code) {
            if (preg_match('/-v(\d+)$/', (string) $code, $match) === 1) {
                $highest = max($highest, (int) $match[1]);
            }
        }

        return $highest;
    }

    private function toMinor(string $amount): ?int
    {
        // "1.230,00" (Turkish grouping) is read like "1230,00"; a point is a thousands mark only before a decimal comma.
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{1,2}$/', $amount) === 1) {
            $amount = str_replace('.', '', $amount);
        }

        if (preg_match('/^(\d{1,9})(?:[.,](\d{1,2}))?$/', $amount, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /**
     * @param  list<array{width: int, height: int, amount: int}>  $cells
     * @return list<array{line: int|null, code: string}>
     */
    private function gridProblems(array $cells): array
    {
        if ($cells === []) {
            return [];
        }

        $widths = array_unique(array_column($cells, 'width'));
        $heights = array_unique(array_column($cells, 'height'));

        return count($cells) === count($widths) * count($heights) ? [] : [['line' => null, 'code' => 'incomplete_grid']];
    }
}
