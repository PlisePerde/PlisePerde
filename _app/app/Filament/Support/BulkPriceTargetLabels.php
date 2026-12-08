<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Human readable labels for the price targets of a bulk price preview: the product or option name, never an internal id.
 */
final readonly class BulkPriceTargetLabels
{
    public function __construct(private Locales $locales) {}

    /**
     * @param  list<array{type: string, id: int, product_id: int|null}>  $rows
     * @return list<string> one label per row, in the same order
     */
    public function for(array $rows): array
    {
        $locale = $this->locales->default()->code;
        $products = $this->productNames($rows, $locale);
        $options = $this->optionNames($rows, $locale) + $this->variantNames($rows) + $this->cellSizes($rows);

        return array_map(static function (array $row) use ($products, $options): string {
            $kind = (string) __('admin.bulk_price.targets.'.$row['type']);
            $name = trim(implode(' · ', array_filter([
                $row['product_id'] !== null ? ($products[$row['product_id']] ?? null) : null,
                $options[$row['type'].':'.$row['id']] ?? null,
            ])));

            return $name === '' ? $kind : $name.' — '.$kind;
        }, $rows);
    }

    /**
     * @param  list<array{product_id: int|null}>  $rows
     * @return array<int, string>
     */
    private function productNames(array $rows, string $locale): array
    {
        $ids = array_values(array_unique(array_filter(array_column($rows, 'product_id'))));

        return $ids === [] ? [] : DB::table('product_translations')->whereIn('product_id', $ids)->where('locale', $locale)->pluck('name', 'product_id')->map(strval(...))->all();
    }

    /**
     * @param  list<array{type: string, id: int}>  $rows
     * @return array<string, string> "type:id" => option name (option rows only)
     */
    private function optionNames(array $rows, string $locale): array
    {
        $names = [];

        $valueIds = $this->ids($rows, 'option_value');
        $overrideIds = $this->ids($rows, 'option_override');

        if ($valueIds !== []) {
            foreach (DB::table('option_translations')->whereIn('option_id', $valueIds)->where('locale', $locale)->get(['option_id', 'name']) as $row) {
                $names['option_value:'.$row->option_id] = (string) $row->name;
            }
        }

        if ($overrideIds !== []) {
            $query = DB::table('product_options as po')->join('option_translations as t', 't.option_id', '=', 'po.option_id')
                ->whereIn('po.id', $overrideIds)->where('t.locale', $locale)->get(['po.id', 't.name']);

            foreach ($query as $row) {
                $names['option_override:'.$row->id] = (string) $row->name;
            }
        }

        return $names;
    }

    /**
     * @param  list<array{type: string, id: int}>  $rows
     * @return array<string, string> "variant:id" => stock code
     */
    private function variantNames(array $rows): array
    {
        $ids = $this->ids($rows, 'variant');
        $names = [];

        foreach ($ids === [] ? [] : DB::table('product_variants')->whereIn('id', $ids)->get(['id', 'sku_key']) as $row) {
            $names['variant:'.$row->id] = (string) $row->sku_key;
        }

        return $names;
    }

    /**
     * @param  list<array{type: string, id: int}>  $rows
     * @return array<string, string> "matrix_cell:id" => table name and size
     */
    private function cellSizes(array $rows): array
    {
        $ids = $this->ids($rows, 'matrix_cell');
        $names = [];

        foreach ($ids === [] ? [] : DB::table('price_matrix_cells as c')->join('price_matrices as m', 'm.id', '=', 'c.price_matrix_id')->whereIn('c.id', $ids)->get(['c.id', 'm.name', 'c.width_max_mm', 'c.height_max_mm']) as $row) {
            $names['matrix_cell:'.$row->id] = $row->name.' '.$row->width_max_mm.' × '.$row->height_max_mm.' mm';
        }

        return $names;
    }

    /**
     * @param  list<array{type: string, id: int}>  $rows
     * @return list<int>
     */
    private function ids(array $rows, string $type): array
    {
        return array_values(array_unique(array_map(static fn (array $row): int => $row['id'], array_filter($rows, static fn (array $row): bool => $row['type'] === $type))));
    }
}
