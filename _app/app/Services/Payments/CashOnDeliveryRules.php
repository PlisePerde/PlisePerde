<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Cart;
use App\Settings\PaymentSettings;
use Illuminate\Support\Facades\DB;

/**
 * When cash on delivery is offered (ODM-35, ODM-37, ODM-39, ODM-40): the setting is on, the cart's zone is a domestic one, every
 * line is of a product type the settings allow, the chosen carrier collects on delivery and the customer is not blocked by earlier
 * refusals. Made-to-measure goods are only allowed when the settings list them (Q-23). Before a carrier is chosen the carrier
 * test is skipped; the order is only placed with a chosen one.
 */
final readonly class CashOnDeliveryRules
{
    public function __construct(private PaymentSettings $settings, private CashOnDeliveryRefusals $refusals, private DomesticZones $zones) {}

    public function allows(Cart $cart, ?string $carrierCode = null, ?int $userId = null, ?string $email = null): bool
    {
        if (! $this->settings->cash_on_delivery_enabled) {
            return false;
        }

        if (! $this->zones->isDomestic($cart->zone_id) || ($carrierCode !== null && ! $this->carrierCollects($carrierCode)) || $this->refusals->blocks($userId, $email)) {
            return false;
        }

        $types = $this->cartTypes($cart);

        return $types !== [] && $this->excludedTypes($types) === [];
    }

    /**
     * ODM-40: whether cash on delivery is hidden only because the cart holds goods the settings do not allow for it, so the
     * payment step can say why.
     */
    public function isHiddenByProducts(Cart $cart): bool
    {
        return $this->settings->cash_on_delivery_enabled && $this->zones->isDomestic($cart->zone_id) && $this->excludedTypes($this->cartTypes($cart)) !== [];
    }

    /**
     * @return list<string>
     */
    private function cartTypes(Cart $cart): array
    {
        return array_values(array_map(strval(...), DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.cart_id', $cart->id)->distinct()->pluck('p.type')->all()));
    }

    /**
     * @param  list<string>  $types
     * @return list<string>
     */
    private function excludedTypes(array $types): array
    {
        return array_values(array_diff($types, array_map(strval(...), $this->settings->cash_on_delivery_product_types)));
    }

    private function carrierCollects(string $carrierCode): bool
    {
        return DB::table('shipping_carriers')->where('code_key', $carrierCode)->where('supports_cod', true)->exists();
    }
}
