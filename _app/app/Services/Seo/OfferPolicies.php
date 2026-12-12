<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Zone;
use App\Services\Pricing\PriceDisplay;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Production\WorkingWeekdays;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\ZoneCountryCodes;
use App\Services\Shipping\ProductShipping;
use App\Services\Store\ProductLeadTime;
use App\Settings\GeneralSettings;
use App\Settings\ProductionSettings;
use App\Settings\ReturnSettings;
use Carbon\CarbonImmutable;

/**
 * The shipping and return parts of a product offer (SD-30, SD-31). Only facts the shop has set up are written: an unset
 * return window or an unknown shipping fee leaves the property out instead of inventing a value.
 */
final readonly class OfferPolicies
{
    /** @var array<string, string> `returns.return_fees` => schema.org value; the setting stays empty until the return terms are decided */
    private const array RETURN_FEES = ['free' => 'https://schema.org/FreeReturn', 'customer' => 'https://schema.org/ReturnFeesCustomerResponsibility'];

    public function __construct(
        private PriceDisplay $display,
        private ProductShipping $productShipping,
        private BaseCurrency $currencies,
        private ReturnSettings $returns,
        private DeliveryDateEstimator $delivery,
        private ZoneCountryCodes $zoneCountries,
        private WorkingWeekdays $weekdays,
        private ProductionSettings $production,
        private GeneralSettings $general,
    ) {}

    /**
     * Written only when the fee of one unit is known from the shop's own set-up ({@see ProductShipping}): free, or the
     * cheapest carrier rate for the starting size, which the product page prints too.
     *
     * @return array<string, mixed>|null
     */
    public function shipping(Product $product, int $unitNetMinor, ?ProductVariant $variant = null): ?array
    {
        $zone = $this->display->zone();
        $countries = $zone instanceof Zone ? $this->zoneCountries->of($zone->id) : [];
        $fee = $zone instanceof Zone && $countries !== [] ? $this->productShipping->unitFee($product, $unitNetMinor, $zone, $variant) : null;

        if (! $zone instanceof Zone || $fee === null) {
            return null;
        }

        $details = [
            '@type' => 'OfferShippingDetails',
            'shippingDestination' => array_map(static fn (string $code): array => ['@type' => 'DefinedRegion', 'addressCountry' => $code], $countries),
            'shippingRate' => $this->amount($fee, $zone->currency_code),
        ];
        $transit = $this->delivery->transitDays($zone->id);
        // Handling is the product's production time in business days, the same value the Merchant feed sends (SD-30, GMC-16).
        $lead = app(ProductLeadTime::class)->of($product);
        $delivery = array_filter([
            '@type' => 'ShippingDeliveryTime',
            'handlingTime' => $lead === null ? null : ['@type' => 'QuantitativeValue', 'minValue' => $lead['min'], 'maxValue' => $lead['max'], 'unitCode' => 'DAY'],
            'businessDays' => $lead === null ? null : ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array_map(static fn (string $day): string => 'https://schema.org/'.$day, $this->weekdays->names())],
            'cutOffTime' => $lead === null ? null : $this->cutOffTime(),
            'transitTime' => $transit === null ? null : ['@type' => 'QuantitativeValue', 'minValue' => $transit['min'], 'maxValue' => $transit['max'], 'unitCode' => 'DAY'],
        ], static fn (mixed $value): bool => $value !== null);

        if (count($delivery) > 1) {
            $details['deliveryTime'] = $delivery;
        }

        return $details;
    }

    /**
     * The hour after which an order counts for the next working day, with the shop's own offset (14:00:00+03:00); null while none is set.
     */
    private function cutOffTime(): ?string
    {
        $cutoff = $this->production->daily_cutoff_time;

        return $cutoff === null || $cutoff === '' ? null : CarbonImmutable::now($this->general->timezone)->setTimeFromTimeString($cutoff)->format('H:i:sP');
    }

    /**
     * The shipping terms of the whole shop for the organisation node: free from the threshold and, with a flat tariff, what
     * an order below it pays. Null when neither is set up.
     *
     * @return array<string, mixed>|null
     */
    public function shippingService(string $name): ?array
    {
        $zone = $this->display->zone();
        $countries = $zone instanceof Zone ? $this->zoneCountries->of($zone->id) : [];

        if (! $zone instanceof Zone || $countries === []) {
            return null;
        }

        ['threshold_minor' => $threshold, 'flat_minor' => $flat] = $this->productShipping->zoneTerms($zone);
        $transit = $this->delivery->transitDays($zone->id);
        $condition = fn (int $fee, ?int $from, ?int $to): array => array_filter([
            '@type' => 'ShippingConditions',
            'shippingDestination' => array_map(static fn (string $code): array => ['@type' => 'DefinedRegion', 'addressCountry' => $code], $countries),
            'orderValue' => $from === null && $to === null ? null : array_filter([
                '@type' => 'MonetaryAmount', 'currency' => $zone->currency_code,
                'minValue' => $this->plain($from ?? 0, $zone->currency_code), 'maxValue' => $to === null ? null : $this->plain($to, $zone->currency_code),
            ], static fn (mixed $value): bool => $value !== null),
            'shippingRate' => $this->amount($fee, $zone->currency_code),
            'transitTime' => $transit === null ? null : ['@type' => 'ServicePeriod', 'duration' => ['@type' => 'QuantitativeValue', 'minValue' => $transit['min'], 'maxValue' => $transit['max'], 'unitCode' => 'DAY']],
        ], static fn (mixed $value): bool => $value !== null);
        $conditions = [];

        if ($threshold !== null) {
            $conditions[] = $condition(0, $threshold, null);
        }

        if ($flat !== null) {
            $conditions[] = $condition($flat, null, $threshold === null ? null : $threshold - 1);
        }

        return $conditions === [] ? null : ['@type' => 'ShippingService', 'name' => $name, 'shippingConditions' => $conditions];
    }

    /**
     * Made-to-measure goods are excluded from withdrawal; other goods follow the legal withdrawal window setting. Faulty
     * goods are a separate legal right and are not part of this property (SD-32).
     *
     * @return array<string, mixed>|null
     */
    public function returnPolicy(Product $product): ?array
    {
        $zone = $this->display->zone();
        $countries = $zone instanceof Zone ? $this->zoneCountries->of($zone->id) : [];

        if ($countries === []) {
            return null;
        }

        $policy = ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => $countries];

        if ($product->type->isWithdrawalExempt()) {
            return [...$policy, 'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted'];
        }

        $days = $this->returns->withdrawal_days;

        if ($days === null || $days < 1) {
            return null;
        }

        $fees = self::RETURN_FEES[(string) $this->returns->return_fees] ?? null;

        return array_filter([...$policy, 'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow', 'merchantReturnDays' => $days, 'returnMethod' => 'https://schema.org/ReturnByMail', 'returnFees' => $fees], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return array{'@type': string, value: string, currency: string}
     */
    private function amount(int $minor, string $currencyCode): array
    {
        return ['@type' => 'MonetaryAmount', 'value' => $this->plain($minor, $currencyCode), 'currency' => $currencyCode];
    }

    /**
     * A minor amount as schema.org wants it ("1234.50"), by integer maths on the currency's own exponent.
     */
    private function plain(int $minor, string $currencyCode): string
    {
        $exponent = $this->currencies->exponentOf($currencyCode);
        $digits = str_pad((string) $minor, $exponent + 1, '0', STR_PAD_LEFT);

        return $exponent === 0 ? $digits : substr($digits, 0, -$exponent).'.'.substr($digits, -$exponent);
    }
}
