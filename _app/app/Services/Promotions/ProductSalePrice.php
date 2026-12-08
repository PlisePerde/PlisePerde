<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\SalePrice;
use App\Enums\PromotionKind;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use App\Services\Pricing\MoneyRounding;
use App\Services\Pricing\PriceEntry;
use App\Services\Pricing\ReferencePrice;
use Illuminate\Support\Facades\DB;

/**
 * The product-level discount that may reach the page, the JSON-LD and the feed (KMP-46…KMP-52): only an automatic flat percent
 * promotion that is running and has no condition at all (no minimum, no limit, no tiers, no audience) is unconditional; one that targets
 * products applies only to the products it names. Anything with a
 * condition stays a cart matter and shows only as the "in cart" badge. The struck-through price is never typed: it is the lowest
 * price of the history window, and only when the sale price is really below it.
 */
final readonly class ProductSalePrice
{
    private const int BASIS_POINTS = 10000;

    public function __construct(private ReferencePrice $reference, private PromotionTargeting $targeting, private RequestMemo $memo, private MoneyRounding $rounding, private PriceEntry $entry, private ProductCategoryIds $categories) {}

    /**
     * Reads the categories of a whole list at once, so pricing each of its products does not ask again.
     *
     * @param  list<int>  $productIds
     */
    public function primeCategories(array $productIds): void
    {
        $rows = DB::table('category_product')->whereIn('product_id', $productIds)->get(['product_id', 'category_id'])->groupBy('product_id');

        foreach ($productIds as $id) {
            $this->categories->prime($id, array_values(($rows->get($id) ?? collect())->map(static fn (\stdClass $row): int => (int) $row->category_id)->all()));
        }
    }

    /**
     * @param  int|null  $listEnteredMinor  the typed list price with VAT when the catalogue holds VAT-included amounts (spec 062):
     *                                      the discount is taken from it and the net sale price split out of the result
     */
    public function for(Product $product, int $listUnitNetMinor, ?int $listEnteredMinor = null): ?SalePrice
    {
        $best = null;
        $categoryIds = $this->categories->of($product->id);

        foreach ($this->unconditional() as $row) {
            if (($row->starts_at !== null && now()->lessThan((string) $row->starts_at)) || ($row->ends_at !== null && now()->greaterThanOrEqualTo((string) $row->ends_at))) {
                continue;
            }

            if (! $this->targeting->appliesToProduct((int) $row->id, $product->id, $categoryIds)) {
                continue;
            }

            if ($best === null || $this->beats($row, $best)) {
                $best = $row;
            }
        }

        if ($best === null) {
            return null;
        }

        // The cart takes the same percentage with the same configured rounding (FYT-07), so the page, the structured data and the order agree to the kuruş.
        $typedList = $listEnteredMinor ?? $listUnitNetMinor;
        $typedSale = $typedList - $this->rounding->ratio(bcmul((string) $typedList, (string) (int) $best->discount_bp, 0), self::BASIS_POINTS);
        $sale = $listEnteredMinor === null ? $typedSale : $this->entry->netOf($typedSale, $this->entry->homeRate($product));

        if ($sale >= $listUnitNetMinor) {
            return null;
        }

        return new SalePrice((int) $best->id, $sale, $this->reference->strikethroughAmount($product, $sale, runningPromotionId: (int) $best->id), $best->ends_at === null ? null : (string) $best->ends_at, $listEnteredMinor === null ? null : $typedSale, $best->starts_at === null ? null : (string) $best->starts_at);
    }

    /**
     * Every running-or-scheduled automatic flat percent promotion without any condition; the same list serves every product of a
     * page, so it is read once per request.
     *
     * @return list<\stdClass>
     */
    private function unconditional(): array
    {
        return $this->memo->remember('sale-price:promotions', static fn (): array => array_values(DB::table('promotions')->where('kind', PromotionKind::Automatic->value)->where('status', 'active')->where('discount_type', 'percent')->where('is_tiered', false)->whereNull('offer_id')
            ->whereNull('min_subtotal_minor')->whereNull('max_subtotal_minor')->whereNull('min_quantity')->whereNull('max_quantity')->whereNull('min_area_mm2')->whereNull('max_area_mm2')
            ->whereNull('usage_limit')->whereNull('per_customer_limit')->whereNotExists(static function ($query): void {
                $query->select(DB::raw(1))->from('promotion_eligibilities')->whereColumn('promotion_eligibilities.promotion_id', 'promotions.id');
            })->get()->all()));
    }

    /**
     * The same choice the cart makes between promotions that are worth the same (CampaignResolver::tieBreak): the larger discount, then the one
     * that ends first (no end last), then the oldest. The page and the order must name the same campaign.
     */
    private function beats(\stdClass $row, \stdClass $best): bool
    {
        if ((int) $row->discount_bp !== (int) $best->discount_bp) {
            return (int) $row->discount_bp > (int) $best->discount_bp;
        }

        return [$row->ends_at === null ? '9999' : (string) $row->ends_at, (int) $row->id] < [$best->ends_at === null ? '9999' : (string) $best->ends_at, (int) $best->id];
    }
}
