<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;

/**
 * Turns the selections of the bulk price page into the products they cover (docs/adr/0176). A category, a brand, a tag, a supplier
 * and a hand-picked list each add their products; the result is their union. A supplier covers every product whose recipe
 * (bill of materials) uses a material the supplier sells, either named in the recipe or reached through the option the customer picks.
 */
final readonly class BulkPriceScope
{
    public function __construct(private TurkishText $text) {}

    /**
     * @param  list<int>  $productIds  hand-picked products
     * @return list<int>
     */
    public function productIds(?int $categoryId = null, ?string $brand = null, ?string $tag = null, ?int $supplierId = null, array $productIds = []): array
    {
        $ids = $productIds;

        if ($categoryId !== null) {
            $ids = [...$ids, ...$this->column(DB::table('category_product')->where('category_id', $categoryId)->pluck('product_id'))];
        }

        if ($brand !== null && trim($brand) !== '') {
            $ids = [...$ids, ...$this->brandProducts(trim($brand))];
        }

        if ($tag !== null && trim($tag) !== '') {
            $ids = [...$ids, ...$this->column(DB::table('product_tags')->where('tag', trim($tag))->pluck('product_id'))];
        }

        if ($supplierId !== null) {
            $ids = [...$ids, ...$this->supplierProducts($supplierId)];
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    /**
     * Every product of the brand however its name is cased or accented ("Alfa", "ALFA" and "alfa" are one brand).
     *
     * @return list<int>
     */
    private function brandProducts(string $brand): array
    {
        $wanted = $this->text->fold($brand);
        $spellings = array_filter(
            array_map(strval(...), DB::table('products')->whereNotNull('brand')->distinct()->pluck('brand')->all()),
            fn (string $spelling): bool => $this->text->fold($spelling) === $wanted,
        );

        return $spellings === [] ? [] : $this->column(DB::table('products')->whereIn('brand', array_values($spellings))->pluck('id'));
    }

    /**
     * @return list<int>
     */
    private function supplierProducts(int $supplierId): array
    {
        $fixed = DB::table('bill_of_materials as b')
            ->join('bom_lines as l', 'l.bill_of_materials_id', '=', 'b.id')
            ->join('supplier_materials as s', 's.material_id', '=', 'l.material_id')
            ->where('s.supplier_id', $supplierId)->where('l.material_source', 'fixed')
            ->pluck('b.product_id');

        $chosen = DB::table('bill_of_materials as b')
            ->join('bom_lines as l', 'l.bill_of_materials_id', '=', 'b.id')
            ->join('options as o', 'o.option_group_id', '=', 'l.option_group_id')
            ->join('option_material_mappings as m', static function ($join): void {
                $join->on('m.option_id', '=', 'o.id')->on('m.material_role', '=', 'l.material_role');
            })
            ->join('supplier_materials as s', 's.material_id', '=', 'm.material_id')
            ->where('s.supplier_id', $supplierId)->where('l.material_source', 'selected_option')
            ->pluck('b.product_id');

        return $this->column($fixed->merge($chosen));
    }

    /**
     * @param  iterable<int, mixed>  $values
     * @return list<int>
     */
    private function column(iterable $values): array
    {
        $ids = [];

        foreach ($values as $value) {
            $ids[] = (int) $value;
        }

        return $ids;
    }
}
