<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CouponDiscount;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Zone;
use App\Services\Cart\CartPricer;
use App\Services\Checkout\OrderPromotions;
use App\Services\Localization\MoneyFormatter;
use LogicException;

/**
 * Which running discounts one sample line would get, through the cart's own pricing and combination rules
 * (docs/06-panels/blueprints/admin-campaign.md, BE-02). The cart and its line exist only in memory.
 */
final readonly class CampaignTrial
{
    private const string CUSTOMER_KEY = 'panel-trial';

    private const string SOURCE = 'storefront';

    public function __construct(private CartPricer $pricer, private OrderPromotions $promotions, private PromotionTitles $titles, private MoneyFormatter $money) {}

    /**
     * @param  list<int>  $optionIds
     * @return array{error: string|null, total: string|null, applied: list<string>}
     */
    public function run(int $productId, ?int $variantId, ?int $widthMm, ?int $heightMm, array $optionIds, int $quantity, Zone $zone): array
    {
        $item = new CartItem(['cart_id' => 0, 'product_id' => $productId, 'variant_id' => $variantId, 'width_mm' => $widthMm, 'height_mm' => $heightMm, 'quantity' => $quantity, 'configuration' => ['options' => $optionIds]]);

        try {
            $line = $this->pricer->price($item, $zone, null);
        } catch (InvalidConfigurationException $exception) {
            return ['error' => $exception->userMessage(), 'total' => null, 'applied' => []];
        } catch (LogicException) {
            return ['error' => (string) __('order_ops.campaign.not_priced'), 'total' => null, 'applied' => []];
        }

        $applied = $this->promotions->applied(new Cart, $zone, [1 => $line], self::CUSTOMER_KEY, 0, null, null, null, self::SOURCE, null, null);
        $locale = app()->getLocale();
        $titles = $this->titles->for(array_map(static fn (CouponDiscount $discount): int => $discount->promotionId, $applied), $locale);
        $format = fn (int $minor): string => $this->money->formatMinor($minor, $zone->currency_code, $locale);

        return [
            'error' => null,
            'total' => $format($line['net']),
            'applied' => array_map(fn (CouponDiscount $discount): string => ($titles[$discount->promotionId] ?? '#'.$discount->promotionId).': −'.$format($discount->discountMinor).($discount->freeShipping ? ' · '.__('promotions.free_shipping') : ''), $applied),
        ];
    }
}
