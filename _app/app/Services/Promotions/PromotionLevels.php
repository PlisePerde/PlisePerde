<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionKind;
use App\Enums\PromotionLevel;
use stdClass;

/**
 * Which stage of the fixed order a promotion belongs to (KMP-15): an automatic campaign that lowers products without any cart
 * requirement (a flat percentage with no minimum or maximum, or the discount of an offer) is a product discount, the same kind that
 * shows on the product page (KMP-51); every other line discount, codes included, is a cart discount.
 */
final class PromotionLevels
{
    private const array CART_BOUNDS = ['min_subtotal_minor', 'max_subtotal_minor', 'min_quantity', 'max_quantity', 'min_area_mm2', 'max_area_mm2'];

    public static function of(stdClass $rule): PromotionLevel
    {
        if ($rule->kind !== PromotionKind::Automatic->value) {
            return PromotionLevel::Cart;
        }

        if (($rule->offer_id ?? null) !== null) {
            return PromotionLevel::Product;
        }

        $conditional = array_any(self::CART_BOUNDS, static fn (string $bound): bool => ($rule->{$bound} ?? null) !== null);

        return $rule->discount_type === 'percent' && ! (bool) $rule->is_tiered && ! $conditional ? PromotionLevel::Product : PromotionLevel::Cart;
    }
}
