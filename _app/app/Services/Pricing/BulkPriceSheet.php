<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Exceptions\Pricing\BulkPriceSheetException;
use App\Exceptions\Pricing\SheetTooLargeException;
use App\Services\Localization\Locales;
use App\Services\Localization\MinorUnits;
use App\Services\Reports\AccountingSpreadsheet;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use Generator;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Excel / CSV exchange for the bulk price page (T-3.8.03): the export lists every price a selection touches with its current value and an
 * empty `new_price` column; the import reads the filled-in file back into exact new prices. Only rows with a `new_price` change anything.
 * Amounts are decimal text from integer minor units (no float); the import takes `12.5` or `12,50`, at most two decimals, and the
 * same target twice in one file is refused. Text that a spreadsheet would run as a formula is neutralised in the export.
 */
final readonly class BulkPriceSheet
{
    public const string CSV = 'csv';

    /** @var list<string> */
    public const array FORMATS = [self::CSV, AccountingSpreadsheet::EXTENSION];

    /** @var list<string> */
    public const array HEADER = ['target_type', 'target_id', 'product', 'item', 'current_price', 'new_price'];

    private const string AMOUNT_PATTERN = '/^-?\d{1,15}([.,]\d{1,2})?$/';

    private const string LABEL_KEY = 'admin_export.sheet_headers.bulk_price.';

    private const int NEW_PRICE_COLUMN = 5;

    private const int CURRENT_PRICE_COLUMN = 4;

    /**
     * The header line of the file in readable words; the import also reads the machine names of {@see self::HEADER} (TD-148).
     *
     * @return list<string>
     */
    public static function headerLabels(): array
    {
        return array_map(static fn (string $column): string => (string) __(self::LABEL_KEY.$column), self::HEADER);
    }

    public function __construct(private BulkPriceTargets $targets, private SheetRows $sheet, private AccountingSpreadsheet $spreadsheet, private Locales $locales) {}

    public static function contentType(string $format): string
    {
        return $format === AccountingSpreadsheet::EXTENSION ? AccountingSpreadsheet::CONTENT_TYPE : 'text/csv; charset=UTF-8';
    }

    /**
     * Writes the export as CSV (UTF-8 with a byte order mark so Excel reads it right) or Excel to a file path or `php://output`.
     *
     * @param  list<int>  $productIds
     * @param  list<int>  $optionGroupIds
     */
    public function writeTo(string $target, string $format, array $productIds, bool $includeOverrides, array $optionGroupIds): void
    {
        $rows = $this->rows($productIds, $includeOverrides, $optionGroupIds);

        if ($format === AccountingSpreadsheet::EXTENSION) {
            $this->spreadsheet->write($target, $rows, [self::CURRENT_PRICE_COLUMN]);

            return;
        }

        $stream = fopen($target, 'wb');

        if ($stream === false) {
            throw new RuntimeException('The export target could not be opened.');
        }

        CsvFile::begin($stream);

        foreach ($rows as $row) {
            fputcsv($stream, $row, CsvFile::DELIMITER, '"', '');
        }

        fclose($stream);
    }

    /**
     * @param  list<int>  $productIds
     * @param  list<int>  $optionGroupIds
     * @return Generator<int, list<string>>
     */
    public function rows(array $productIds, bool $includeOverrides, array $optionGroupIds): Generator
    {
        yield self::headerLabels();

        $targets = $this->targets->targets($productIds, $includeOverrides, $optionGroupIds);
        $products = $this->productNames($targets);
        $items = $this->itemLabels($targets);

        foreach ($targets as $target) {
            yield [
                $target['type'], (string) $target['id'],
                SpreadsheetText::safe($target['product_id'] === null ? '' : ($products[$target['product_id']] ?? '')),
                SpreadsheetText::safe($items[$target['type'].':'.$target['id']] ?? ''),
                MinorUnits::format($target['old']), '',
            ];
        }
    }

    /**
     * Reads the filled-in file into new prices; a row with an empty `new_price` is left out.
     *
     * @return list<array{type: string, id: int, new: int}>
     *
     * @throws BulkPriceSheetException
     */
    public function read(string $path, string $extension): array
    {
        $extension = strtr($extension, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
        $size = filesize($path);

        if (! in_array($extension, SheetRows::EXTENSIONS, true) || $size === false || $size > config()->integer('pricing.import_max_bytes')) {
            throw new BulkPriceSheetException([['line' => null, 'code' => 'unreadable_file']]);
        }

        try {
            $rows = $this->sheet->rows($path, $extension);
        } catch (SheetTooLargeException) {
            throw new BulkPriceSheetException([['line' => null, 'code' => 'too_many_rows']]);
        } catch (Throwable) {
            throw new BulkPriceSheetException([['line' => null, 'code' => 'unreadable_file']]);
        }

        $changes = [];
        $problems = [];
        $seen = [];

        foreach ($rows as $index => $row) {
            $line = $index + 1;

            if (($index === 0 && in_array(ltrim($row[0] ?? '', "\xEF\xBB\xBF"), [self::HEADER[0], self::headerLabels()[0]], true)) || implode('', $row) === '') {
                continue;
            }

            $price = trim($row[self::NEW_PRICE_COLUMN] ?? '');

            if ($price === '') {
                continue;
            }

            $type = $row[0] ?? '';
            $id = $row[1] ?? '';
            $code = $this->problem($type, $id, $price, $seen);

            if ($code !== null) {
                $problems[] = ['line' => $line, 'code' => $code];

                continue;
            }

            $seen[$type.':'.$id] = true;
            $changes[] = ['type' => $type, 'id' => (int) $id, 'new' => $this->minor($price)];
        }

        if ($problems !== []) {
            throw new BulkPriceSheetException($problems);
        }

        if ($changes === []) {
            throw new BulkPriceSheetException([['line' => null, 'code' => 'no_prices']]);
        }

        return $changes;
    }

    /**
     * @param  array<string, true>  $seen
     */
    private function problem(string $type, string $id, string $price, array $seen): ?string
    {
        return match (true) {
            ! in_array($type, ['variant', 'matrix_cell', 'option_override', 'option_value'], true) => 'unknown_type',
            preg_match('/^\d{1,18}$/', $id) !== 1 => 'bad_id',
            preg_match(self::AMOUNT_PATTERN, $price) !== 1 => 'bad_price',
            isset($seen[$type.':'.$id]) => 'duplicate',
            default => null,
        };
    }

    private function minor(string $price): int
    {
        $minor = MinorUnits::parse(ltrim($price, '-'));

        return str_starts_with($price, '-') ? -$minor : $minor;
    }

    /**
     * @param  list<array{type: string, id: int, product_id: int|null, old: int}>  $targets
     * @return array<int, string>
     */
    private function productNames(array $targets): array
    {
        $ids = array_values(array_unique(array_filter(array_column($targets, 'product_id'), static fn (mixed $id): bool => $id !== null)));
        $names = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $default = $this->locales->default()->code;

            // The default language's name wins; a product without one shows another language's name, never its internal id.
            foreach (DB::table('product_translations')->whereIn('product_id', $chunk)->orderBy('id')->get(['product_id', 'locale', 'name']) as $row) {
                if (! isset($names[(int) $row->product_id]) || $row->locale === $default) {
                    $names[(int) $row->product_id] = (string) $row->name;
                }
            }

            foreach (DB::table('products')->whereIn('id', array_diff($chunk, array_keys($names)))->get(['id', 'public_id']) as $row) {
                $names[(int) $row->id] = (string) $row->public_id;
            }
        }

        return $names;
    }

    /**
     * @param  list<array{type: string, id: int, product_id: int|null, old: int}>  $targets
     * @return array<string, string> "type:id" => what the price belongs to
     */
    private function itemLabels(array $targets): array
    {
        $labels = [];

        foreach (array_chunk($targets, 500) as $chunk) {
            $of = static fn (string $type): array => array_values(array_map(static fn (array $target): int => $target['id'], array_filter($chunk, static fn (array $target): bool => $target['type'] === $type)));

            foreach (DB::table('product_variants')->whereIn('id', $of('variant'))->get(['id', 'sku_key']) as $row) {
                $labels['variant:'.$row->id] = (string) $row->sku_key;
            }

            foreach (DB::table('price_matrix_cells')->whereIn('id', $of('matrix_cell'))->get(['id', 'width_max_mm', 'height_max_mm']) as $row) {
                $labels['matrix_cell:'.$row->id] = $row->width_max_mm.' x '.$row->height_max_mm.' mm';
            }

            foreach (DB::table('product_options as p')->join('options as o', 'o.id', '=', 'p.option_id')->whereIn('p.id', $of('option_override'))->get(['p.id', 'o.value_key']) as $row) {
                $labels['option_override:'.$row->id] = (string) $row->value_key;
            }

            foreach (DB::table('options as o')->join('option_groups as g', 'g.id', '=', 'o.option_group_id')->whereIn('o.id', $of('option_value'))->get(['o.id', 'g.code_key', 'o.value_key']) as $row) {
                $labels['option_value:'.$row->id] = $row->code_key.' / '.$row->value_key;
            }
        }

        return $labels;
    }
}
