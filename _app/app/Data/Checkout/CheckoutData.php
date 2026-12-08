<?php

declare(strict_types=1);

namespace App\Data\Checkout;

use App\Enums\OrderSource;
use App\Enums\PaymentMethod;

/**
 * Everything the customer chose at checkout. Amounts are never part of it: the server prices the cart again (MSF-06).
 */
final readonly class CheckoutData
{
    public function __construct(
        public string $requestKey,
        public ?string $email,
        public ?string $phone,
        public string $firstName,
        public string $lastName,
        public AddressData $shipping,
        public ?AddressData $billing,
        public PaymentMethod $paymentMethod,
        public ?string $customerNote = null,
        public ?string $shippingQuoteId = null,
        /** @var list<string> */
        public array $acceptedLegalCodes = [],
        public ?string $ip = null,
        public ?string $couponCode = null,
        public string $source = OrderSource::Storefront->value,
        public ?int $exchangeOfOrderId = null,
        /** Net amount of the returned lines the exchange order is credited with (IAD-56); only an `exchange` order may carry it. */
        public int $exchangeCreditNetMinor = 0,
        /** Kept only as a keyed hash beside the legal acceptances, as proof of the device that accepted (YSL-16). */
        public ?string $userAgent = null,
        /** The customer's own, later delivery day (Y-m-d, URT-31); ignored unless production.align_to_requested_date is on. */
        public ?string $requestedDeliveryDate = null,
        /** What the payment page showed of the filled legal texts (MSF-02). The customer's own checkout always sends it; staff channels, which confirm the texts with the buyer themselves, send none. */
        public ?string $legalFingerprint = null,
        /** The cart version the customer was looking at; a cart that moved on since refuses the order. Staff channels send none. */
        public ?int $cartVersion = null,
        /** The staff member typing the order, written on its first history row (SPR-06). */
        public ?int $actorUserId = null,
        /** The day (Y-m-d) and part of the day the customer prefers for the installation visit (SPT-26); the team confirms the time. */
        public ?string $visitDate = null,
        public ?string $visitSlot = null,
        /** The delivery day (Y-m-d) beyond the longest time to deliver that the buyer separately agreed to (contract 6.2). */
        public ?string $acceptedLateDeliveryDate = null,
        /** The buyer's express request that a bought service starts before the withdrawal period ends (LEG-03-0095). */
        public bool $serviceEarlyStartRequested = false,
    ) {}

    /**
     * Stable digest of the choices that decide the order content; the same key with another digest is a conflict (SCO-04).
     */
    public function digest(int $cartVersion, int $zoneId, string $currencyCode): string
    {
        return hash('sha256', json_encode([
            'cart_version' => $cartVersion,
            // The region decides tax, price and currency, so it is part of what the customer confirmed (SCO-04).
            'zone' => $zoneId,
            'currency' => $currencyCode,
            'email' => $this->email,
            'phone' => $this->phone,
            'name' => [$this->firstName, $this->lastName],
            'shipping' => get_object_vars($this->shipping),
            'billing' => $this->billing instanceof AddressData ? get_object_vars($this->billing) : null,
            'payment' => $this->paymentMethod->value,
            'shipping_quote' => $this->shippingQuoteId,
            'coupon' => $this->couponCode,
            'note' => $this->customerNote,
            'requested_delivery' => $this->requestedDeliveryDate,
            'visit' => [$this->visitDate, $this->visitSlot],
            'late_delivery' => $this->acceptedLateDeliveryDate,
            'service_early_start' => $this->serviceEarlyStartRequested,
            'legal' => $this->sortedLegalCodes(),
            'source' => $this->source,
            'exchange_of' => $this->exchangeOfOrderId,
            'exchange_credit_net' => $this->exchangeCreditNetMinor,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<string>
     */
    private function sortedLegalCodes(): array
    {
        $codes = $this->acceptedLegalCodes;
        sort($codes);

        return $codes;
    }
}
