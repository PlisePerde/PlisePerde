<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\PricingStrategy;
use App\Exceptions\Customers\GroupPriceException;
use App\Exceptions\Pricing\SheetTooLargeException;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Services\Pricing\SheetRows;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A group price list read from a CSV or Excel file with the columns `sku;price;scope` (U-04): the SKU names a variant, the
 * price is in lira, and scope "product" sets the price for the whole product of that SKU. The file is judged as a whole: one
 * bad line and nothing is written. Valid dates are not part of the file; existing ones are kept.
 */
final readonly class GroupPriceImport
{
    private const string AMOUNT = '/^(\d{1,10})(?:[.,](\d{1,2}))?$/D';

    private const int MINOR_PER_MAJOR = 100;

    public function __construct(private SheetRows $sheet, private GroupPrices $prices) {}

    /**
     * What the file would do, without writing anything.
     *
     * @return array{rows: list<array{line: int, sku: string, product_id: int, variant_id: int|null, price_minor: int, existing: CustomerGroupPrice|null}>, new: int, changed: int, same: int, errors: list<array{line: int, code: string}>}
     */
    public function read(CustomerGroup $group, string $path, string $extension): array
    {
        $result = ['rows' => [], 'new' => 0, 'changed' => 0, 'same' => 0, 'errors' => []];
        // ASCII letters only: a file extension is never Turkish text.
        $extension = strtr($extension, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        try {
            $lines = $this->sheet->rows($path, in_array($extension, SheetRows::EXTENSIONS, true) ? $extension : 'csv');
        } catch (SheetTooLargeException) {
            return ['errors' => [['line' => 0, 'code' => 'too_many_rows']]] + $result;
        } catch (Throwable) {
            return ['errors' => [['line' => 0, 'code' => 'unreadable_file']]] + $result;
        }

        $seen = [];

        foreach ($lines as $index => $cells) {
            $line = $index + 1;
            [$sku, $amount, $scope] = [$cells[0] ?? '', $cells[1] ?? '', $cells[2] ?? ''];

            // A header row and empty lines are skipped.
            if (($index === 0 && preg_match(self::AMOUNT, $amount) !== 1) || ($sku === '' && $amount === '')) {
                continue;
            }

            $row = $this->row($group, $line, $sku, $amount, $scope);

            if (is_string($row)) {
                $result['errors'][] = ['line' => $line, 'code' => $row];

                continue;
            }

            $key = $row['variant_id'] === null ? 'product:'.$row['product_id'] : 'variant:'.$row['variant_id'];

            if (isset($seen[$key])) {
                $result['errors'][] = ['line' => $line, 'code' => 'twice'];

                continue;
            }

            $seen[$key] = true;
            $result['rows'][] = $row;
            $result[match (true) {
                ! $row['existing'] instanceof CustomerGroupPrice => 'new',
                $row['existing']->price_minor === $row['price_minor'] => 'same',
                default => 'changed',
            }]++;
        }

        if ($result['rows'] === [] && $result['errors'] === []) {
            $result['errors'][] = ['line' => 0, 'code' => 'empty'];
        }

        return $result;
    }

    /**
     * Writes every row of a file without errors, all or none; each price is audited as a hand-typed one is.
     *
     * @return array{written: int, errors: list<array{line: int, code: string}>}
     *
     * @throws GroupPriceException
     */
    public function apply(CustomerGroup $group, string $path, string $extension): array
    {
        return DB::transaction(function () use ($group, $path, $extension): array {
            $read = $this->read($group, $path, $extension);

            if ($read['errors'] !== []) {
                return ['written' => 0, 'errors' => $read['errors']];
            }

            $written = 0;

            foreach ($read['rows'] as $row) {
                $existing = $row['existing'];

                if ($existing instanceof CustomerGroupPrice && $existing->price_minor === $row['price_minor']) {
                    continue;
                }

                $existing instanceof CustomerGroupPrice
                    ? $this->prices->update($existing, ['price_minor' => $row['price_minor'], 'valid_from' => $existing->valid_from, 'valid_until' => $existing->valid_until])
                    : $this->prices->create($group, ['product_id' => $row['product_id'], 'product_variant_id' => $row['variant_id'], 'price_minor' => $row['price_minor']]);
                $written++;
            }

            return ['written' => $written, 'errors' => []];
        });
    }

    /**
     * @return array{line: int, sku: string, product_id: int, variant_id: int|null, price_minor: int, existing: CustomerGroupPrice|null}|string the row, or why it is refused
     */
    private function row(CustomerGroup $group, int $line, string $sku, string $amount, string $scope): array|string
    {
        if (preg_match(self::AMOUNT, $amount, $parts) !== 1) {
            return 'amount';
        }

        if (! in_array($scope, ['', 'variant', 'product'], true)) {
            return 'scope';
        }

        $variant = DB::table('product_variants')->where('sku_key', $sku)->first(['id', 'product_id']);
        $product = $variant === null ? null : Product::query()->find((int) $variant->product_id);

        if ($variant === null || ! $product instanceof Product) {
            return 'unknown_sku';
        }

        if ($product->pricing_strategy === PricingStrategy::Matrix) {
            return 'matrix';
        }

        if (in_array($product->type->value, ['service', 'fabric_sample'], true)) {
            return 'not_priceable';
        }

        if ((int) $parts[1] * self::MINOR_PER_MAJOR + (int) str_pad($parts[2] ?? '', 2, '0') <= 0) {
            return 'amount';
        }

        $variantId = $scope === 'product' ? null : (int) $variant->id;
        $existing = CustomerGroupPrice::query()->where('customer_group_id', $group->id)->where('scope_key', $variantId === null ? 'product:'.$product->id : 'variant:'.$variantId)->first();

        return ['line' => $line, 'sku' => $sku, 'product_id' => $product->id, 'variant_id' => $variantId, 'price_minor' => (int) $parts[1] * self::MINOR_PER_MAJOR + (int) str_pad($parts[2] ?? '', 2, '0'), 'existing' => $existing];
    }
}
