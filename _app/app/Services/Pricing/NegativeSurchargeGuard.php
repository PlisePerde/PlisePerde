<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceAdjustmentKind;
use App\Enums\PricingStrategy;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * FYT-25: a negative surcharge is allowed, but no choice may bring a list price below zero. For each product the worst case is
 * taken: its lowest base price plus, from every option group, the most negative surcharge, checked at its smallest and largest
 * priced area. A save that would break it is refused in the panel.
 */
final readonly class NegativeSurchargeGuard
{
    private const int BASIS_POINTS = 10000;

    public function __construct(private BillableSizeResolver $sizes, private MoneyRounding $rounding) {}

    /**
     * The first product whose list price could fall below zero if an option took the given figures; null when none could.
     *
     * @param  array<int, array{kind: string, minor: int, bp: int|null}>  $shared  new shared figures of an option value
     * @param  array<int, int|null>  $overrides  new product overrides by option id (used with `$onlyProductId`)
     */
    public function brokenProduct(array $shared = [], array $overrides = [], ?int $onlyProductId = null, ?int $newOptionId = null): ?Product
    {
        $productIds = $onlyProductId !== null ? [$onlyProductId] : DB::table('product_options')->whereIn('option_id', array_keys($shared))->distinct()->pluck('product_id')->map(static fn (mixed $id): int => (int) $id)->all();

        foreach (Product::query()->whereKey($productIds)->get() as $product) {
            if ($this->worstListPrice($product, $shared, $overrides, $newOptionId) < 0) {
                return $product;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array{kind: string, minor: int, bp: int|null}>  $shared
     * @param  array<int, int|null>  $overrides
     */
    private function worstListPrice(Product $product, array $shared, array $overrides, ?int $newOptionId): int
    {
        $options = DB::table('options as o')->leftJoin('product_options as po', static fn ($join) => $join->on('po.option_id', '=', 'o.id')->where('po.product_id', $product->id))
            ->where(static fn ($query) => $query->whereNotNull('po.id')->when($newOptionId !== null, static fn ($inner) => $inner->orWhere('o.id', $newOptionId)))
            ->get(['o.id', 'o.option_group_id', 'o.price_adjustment_kind', 'o.price_adjustment_minor', 'o.price_adjustment_bp', 'po.price_adjustment_override_minor']);

        $smallest = max($this->sizes->flatArea(), (int) $product->min_billable_area_mm2);
        $largest = $product->max_width_mm === null || $product->max_height_mm === null ? $smallest : max($smallest, $this->sizes->roundUp($product->max_width_mm) * $this->sizes->roundUp($product->max_height_mm));
        $worst = null;

        foreach ([$smallest, $largest] as $area) {
            $base = $this->lowestBase($product, $area);
            $perGroup = [];

            foreach ($options as $option) {
                $amount = $this->amount($option, $shared, $overrides, $base, $area);
                $perGroup[$option->option_group_id] = min($perGroup[$option->option_group_id] ?? 0, $amount);
            }

            $total = $base + array_sum($perGroup);
            $worst = $worst === null ? $total : min($worst, $total);
        }

        return $worst;
    }

    /**
     * @param  array<int, array{kind: string, minor: int, bp: int|null}>  $shared
     * @param  array<int, int|null>  $overrides
     */
    private function amount(stdClass $option, array $shared, array $overrides, int $base, int $area): int
    {
        $own = $shared[(int) $option->id] ?? ['kind' => (string) $option->price_adjustment_kind, 'minor' => (int) $option->price_adjustment_minor, 'bp' => $option->price_adjustment_bp === null ? null : (int) $option->price_adjustment_bp];
        $override = array_key_exists((int) $option->id, $overrides) ? $overrides[(int) $option->id] : ($option->price_adjustment_override_minor === null ? null : (int) $option->price_adjustment_override_minor);
        $minor = $override ?? $own['minor'];

        return match (PriceAdjustmentKind::from($own['kind'])) {
            PriceAdjustmentKind::None => 0,
            PriceAdjustmentKind::Fixed => $minor,
            PriceAdjustmentKind::PerArea => $this->rounding->ratio(bcmul((string) $minor, (string) $area, 0), config()->integer('pricing.square_metre_mm2')),
            PriceAdjustmentKind::Percent => $this->rounding->ratio(bcmul((string) $base, (string) ($own['bp'] ?? 0), 0), self::BASIS_POINTS),
        };
    }

    private function lowestBase(Product $product, int $area): int
    {
        if ($product->pricing_strategy === PricingStrategy::Matrix) {
            return (int) DB::table('price_matrix_cells')->whereIn('price_matrix_id', DB::table('price_matrices')->where('product_id', $product->id)->select('id'))->min('amount_minor');
        }

        $variant = (int) DB::table('product_variants')->where('product_id', $product->id)->min('base_price_minor');

        return $product->pricing_strategy === PricingStrategy::Area ? $this->rounding->ratio(bcmul((string) $variant, (string) $area, 0), config()->integer('pricing.square_metre_mm2')) : $variant;
    }
}
