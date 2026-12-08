<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionKind;
use App\Models\Product;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * The only way a conditional discount may show before the cart: a "In the cart %10" badge (KMP-47). A promotion is conditional
 * when it has any minimum or limit; it never changes a product price, a JSON-LD price or a feed price. A promotion that targets
 * products or categories badges only the products it applies to (the same rule as the sale price).
 */
final readonly class CartDiscountBadge
{
    public function __construct(private PromotionTargeting $targeting, private MoneyFormatter $formatter, private ProductCategoryIds $categories, private BaseCurrency $currency) {}

    public function label(?Product $product = null): ?string
    {
        $best = $this->best($product);

        return $best instanceof \stdClass ? $this->text($best) : null;
    }

    /**
     * The badge and, next to it, what the cart must meet for its discount (MSF-21).
     *
     * @return array{label: string, condition: string}|null
     */
    public function badge(?Product $product = null): ?array
    {
        $best = $this->best($product);

        return $best instanceof \stdClass ? [
            'label' => $this->text($best),
            'condition' => $this->condition($best),
        ] : null;
    }

    private function text(\stdClass $best): string
    {
        // The page is one for every visitor (stored), so a members-only discount says so instead of looking open to guests (AKIS-03).
        return (string) __($best->members_only ? 'promotions.in_cart_badge_members' : 'promotions.in_cart_badge', ['percent' => $this->percentNumber((int) $best->discount_bp)]);
    }

    private function condition(\stdClass $best): string
    {
        $parts = [];

        if ($best->min_subtotal_minor !== null) {
            $parts[] = (string) __('promotions.in_cart_condition.min_subtotal', ['amount' => $this->formatter->formatMinor((int) $best->min_subtotal_minor, $this->currency->code(), app()->getLocale())]);
        }

        if ($best->min_quantity !== null) {
            $parts[] = trans_choice('promotions.in_cart_condition.min_quantity', (int) $best->min_quantity, ['count' => (int) $best->min_quantity]);
        }

        // Limits, eligibility rules and upper bounds have no short wording of their own; they are checked in the cart.
        $parts[] = (string) __('promotions.in_cart_condition.checked_in_cart');

        return implode(' ', $parts);
    }

    private function best(?Product $product): ?\stdClass
    {
        $best = null;
        $categoryIds = $product instanceof Product ? $this->categories->of($product->id) : [];

        foreach (DB::table('promotions')->where('kind', PromotionKind::Automatic->value)->where('status', 'active')->where('discount_type', 'percent')->where('is_tiered', false)->whereNull('offer_id')
            ->where(static function ($query): void {
                $query->whereNotNull('min_subtotal_minor')->orWhereNotNull('max_subtotal_minor')->orWhereNotNull('min_quantity')->orWhereNotNull('max_quantity')->orWhereNotNull('min_area_mm2')->orWhereNotNull('max_area_mm2')
                    ->orWhereNotNull('usage_limit')->orWhereNotNull('per_customer_limit')->orWhereExists(static function ($exists): void {
                        $exists->select(DB::raw(1))->from('promotion_eligibilities')->whereColumn('promotion_eligibilities.promotion_id', 'promotions.id');
                    });
            })->get() as $row) {
            if (($row->starts_at !== null && now()->lessThan((string) $row->starts_at)) || ($row->ends_at !== null && now()->greaterThanOrEqualTo((string) $row->ends_at))) {
                continue;
            }

            if ($product instanceof Product && ! $this->targeting->appliesToProduct((int) $row->id, $product->id, $categoryIds)) {
                continue;
            }

            if ((int) $row->discount_bp > (int) ($best->discount_bp ?? 0)) {
                $best = $row;
            }
        }

        return $best;
    }

    /**
     * The rate as a number in the visitor's own decimal mark, without trailing zeros (12,5 or 12.5; 20).
     */
    private function percentNumber(int $basisPoints): string
    {
        $separator = $this->formatter->decimalSeparator(app()->getLocale());
        $fraction = rtrim(str_pad((string) ($basisPoints % 100), 2, '0', STR_PAD_LEFT), '0');

        return intdiv($basisPoints, 100).($fraction === '' ? '' : $separator.$fraction);
    }
}
