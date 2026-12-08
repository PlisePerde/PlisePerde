<?php

declare(strict_types=1);

namespace App\Exceptions\Checkout;

use RuntimeException;

final class CartNotReadyException extends RuntimeException
{
    public const string PRICES_CHANGED = 'prices_changed';

    /** The total the buyer saw no longer holds although no list price moved: the exchange rate or a VAT rate changed (BLG-19). */
    public const string TOTALS_CHANGED = 'totals_changed';

    public const string NOT_SOLD_IN_ZONE = 'not_sold_in_zone';

    /**
     * @param  list<array{item_id: int, product_id: int, old_net_minor: int, new_net_minor: int, quantity: int, old_entered_minor?: int|null, new_entered_minor?: int|null}>  $changes  the lines whose price moved (prices_changed only)
     */
    private function __construct(string $message, public readonly string $reason = 'cart', public readonly array $changes = [])
    {
        parent::__construct($message);
    }

    /** The order the cart already became, when the reason is already_ordered. */
    public ?int $orderId = null;

    public static function alreadyOrdered(int $orderId): self
    {
        $exception = new self('The cart has already become an order.', 'already_ordered');
        $exception->orderId = $orderId;

        return $exception;
    }

    public static function cartChanged(): self
    {
        return new self('The cart changed while the order was being placed.', 'cart_changed');
    }

    public static function empty(): self
    {
        return new self('The cart has no lines.');
    }

    public static function notActive(): self
    {
        return new self('The cart is not open for checkout.');
    }

    public static function commercialInfoMissing(): self
    {
        return new self('The seller details are incomplete, so the shop does not take orders yet.', 'commercial_info');
    }

    public static function legalTextUnavailable(): self
    {
        return new self('A document that needs acceptance has no approved text in the order language, so the shop does not take orders in it (YSL-09).', 'legal_text');
    }

    public static function shippingRequired(): self
    {
        return new self('A shipping option must be chosen.', 'shipping_required');
    }

    public static function shippingOfferExpired(): self
    {
        return new self('The chosen shipping offer is no longer valid.', 'shipping_expired');
    }

    public static function invalidLine(): self
    {
        return new self('A line in the cart no longer holds.', 'invalid_line');
    }

    /**
     * The order must be priced again and confirmed again before it can be placed.
     */
    public static function totalsChanged(): self
    {
        return new self('The amount to pay changed since it was shown.', self::TOTALS_CHANGED);
    }

    /**
     * BLG-10: a line is not sold in the zone the order goes to; it has to be removed first.
     */
    public static function notSoldInZone(): self
    {
        return new self('A line in the cart is not sold in this region.', self::NOT_SOLD_IN_ZONE);
    }

    /**
     * Whether the cart takes the current prices and the buyer confirms the new total.
     */
    public function asksForNewConfirmation(): bool
    {
        return $this->reason === self::PRICES_CHANGED || $this->reason === self::TOTALS_CHANGED;
    }

    /**
     * A line's price is no longer the one the customer was shown; the cart has been priced again and needs a new confirmation (MSF-06, SPT-36).
     *
     * @param  list<array{item_id: int, product_id: int, old_net_minor: int, new_net_minor: int, quantity: int, old_entered_minor?: int|null, new_entered_minor?: int|null}>  $changes
     */
    public static function pricesChanged(array $changes = []): self
    {
        return new self('A price in the cart changed since it was shown.', self::PRICES_CHANGED, $changes);
    }

    public static function currencyUnavailable(): self
    {
        return new self('The exchange rate for this currency cannot be had right now.', 'currency_unavailable');
    }

    public static function serviceOutsideArea(): self
    {
        return new self('A service in the cart cannot be delivered to this address.', 'service_area');
    }

    public static function paymentMethodNotInRegion(): self
    {
        return new self('This payment method is not offered in the region of the cart.', 'payment_region');
    }

    /**
     * BLG-11: the delivery country belongs to no active zone.
     */
    public static function countryNotServed(): self
    {
        return new self('The shop does not deliver to this country.', 'country_not_served');
    }

    /**
     * The expected delivery lies beyond the longest time to deliver and the buyer has not separately agreed to it.
     */
    public static function lateDeliveryNotAccepted(): self
    {
        return new self('The expected delivery is later than the longest time to deliver and was not separately accepted.', 'late_delivery');
    }

    public static function missingContact(): self
    {
        return new self('An e-mail address or a phone number is required.');
    }
}
