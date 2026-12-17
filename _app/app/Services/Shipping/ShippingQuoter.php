<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Contracts\QuotesShipping;
use App\Data\Shipping\Parcel;
use App\Data\Shipping\ShippingOffer;
use App\Exceptions\Shipping\ShippingException;
use App\Models\Cart;
use App\Models\ShippingCarrier;
use App\Services\Cart\FreeShippingProgress;
use App\Services\Promotions\CouponCodeNormalizer;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * Live shipping offers for a cart (KRG-13…KRG-20): every carrier that is active in the cart's zone and can carry the packages
 * gives a price from its rate table; a carrier whose limit a package exceeds, or whose tiers do not cover the value, drops out.
 * With no carrier left the "special shipping (long package)" option appears. Offers are stored against the cart version with
 * an expiry; checkout only verifies them (KRG-17, KRG-18).
 */
final readonly class ShippingQuoter
{
    private const int OFFER_LOCK_SECONDS = 10;

    public function __construct(
        private PackageCalculator $packages,
        private ShippingSettings $settings,
        private FreeShippingProgress $freeShipping,
        private CarrierRegistry $carrierDrivers,
    ) {}

    /**
     * @return list<ShippingOffer> cheapest first; empty when nothing can be offered
     */
    public function offers(Cart $cart, ?string $couponCode = null): array
    {
        $promotionKey = $this->promotionKey($couponCode);
        $this->forgetStaleOffers($cart, $promotionKey);
        $stored = $this->stored($cart);

        if ($stored !== []) {
            return $stored;
        }

        // The offers are stored server-side on purpose (checkout verifies them, KRG-17); two renders of the same cart at once must not store two sets.
        return Cache::lock('shipping:offers:'.$cart->id, self::OFFER_LOCK_SECONDS)->block(self::OFFER_LOCK_SECONDS, function () use ($cart, $couponCode, $promotionKey): array {
            $stored = $this->stored($cart);

            return $stored !== [] ? $stored : $this->quote($cart, $couponCode, $promotionKey);
        });
    }

    /**
     * @return list<ShippingOffer>
     */
    private function quote(Cart $cart, ?string $couponCode, string $promotionKey): array
    {
        $sampleOnly = $this->packages->isSampleOnly($cart);

        if ($sampleOnly) {
            return $this->store($cart, $this->sampleEnvelope($cart), $promotionKey, []);
        }

        try {
            $parcels = $this->packages->parcels($cart);
        } catch (ShippingException) {
            return $this->store($cart, $this->fallback($cart), $promotionKey, []);
        }

        if ($parcels === []) {
            return [];
        }

        $free = $this->freeShipping->for($cart, $couponCode)['reached'] ?? false;
        $offers = [];

        foreach ($this->carriers((int) $cart->zone_id) as $carrier) {
            $price = $this->priceFor($carrier, $cart, $parcels);

            if ($price === null) {
                continue;
            }

            $offers[] = $this->row($carrier, $free ? 0 : $price['amount'], $price['source'], $free, $price['desi_milli']);
        }

        usort($offers, static fn (array $a, array $b): int => [$a['amount'], $a['transit_max']] <=> [$b['amount'], $b['transit_max']]);

        return $this->store($cart, $offers === [] ? $this->fallback($cart) : $offers, $promotionKey, $parcels);
    }

    /**
     * Whether any carrier is set up and active in the cart's zone; without one the shipping step is skipped (launch check flags it).
     */
    public function isConfigured(Cart $cart): bool
    {
        return DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $cart->zone_id)->exists();
    }

    /**
     * A stored offer that still belongs to this cart version and has not expired; anything else is null (KRG-18).
     */
    public function valid(Cart $cart, string $publicId): ?ShippingOffer
    {
        $row = DB::table('shipping_quotes as q')->join('shipping_carriers as c', 'c.id', '=', 'q.carrier_id')
            ->where('q.public_id', $publicId)->where('q.cart_id', $cart->id)->where('q.cart_version', $cart->version)->where('q.expires_at', '>', now())
            ->first(['q.public_id', 'c.code_key', 'c.name', 'q.amount_minor', 'q.currency_code', 'q.transit_min_days', 'q.transit_max_days', 'q.source', 'q.parcels_snapshot']);

        // Packaging edited on the product after the offer was made: the offer no longer describes the packages (KRG-17).
        if ($row === null || ! $this->samePackages($row->parcels_snapshot, $this->currentParcels($cart))) {
            return null;
        }

        return new ShippingOffer((string) $row->public_id, (string) $row->code_key, (string) $row->name, (int) $row->amount_minor, (string) $row->currency_code, (int) $row->transit_min_days, (int) $row->transit_max_days, (string) $row->source, (int) $row->amount_minor === 0);
    }

    /**
     * The carrier code of a stored offer, so a customer's choice can be found again among newly made offers.
     */
    public function carrierCodeOf(string $offerPublicId): ?string
    {
        $code = DB::table('shipping_quotes as q')->join('shipping_carriers as c', 'c.id', '=', 'q.carrier_id')->where('q.public_id', $offerPublicId)->value('c.code_key');

        return is_string($code) ? $code : null;
    }

    /**
     * @return list<stdClass>
     */
    private function carriers(int $zoneId): array
    {
        /** @var list<stdClass> $rows */
        $rows = DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $zoneId)->where('c.code_key', '!=', ShippingCarrier::CUSTOM_CODE)->orderBy('c.sort_order')->orderBy('c.id')
            ->get(['c.id', 'c.code_key', 'c.name', 'c.desi_divisor', 'c.max_length_mm', 'c.max_weight_g', 'c.rounding', 'z.transit_min_days', 'z.transit_max_days'])->all();

        // "Open carriers" (shipping.enabled_carriers) is the shop's master switch: a carrier it leaves out is never sold (TD-049).
        return array_values(array_filter($rows, fn (stdClass $carrier): bool => $this->carrierDrivers->usable((string) $carrier->code_key)));
    }

    /**
     * The carrier's price for the packages with the basis its rate rows use (KRG-15): per package for chargeable desi and
     * weight tiers, one amount per order for a fixed price; null when a limit is exceeded or no tier covers a package.
     *
     * @param  list<Parcel>  $parcels
     * @return array{amount: int, desi_milli: int|null, source: string}|null
     */
    private function priceFor(stdClass $carrier, Cart $cart, array $parcels): ?array
    {
        $pricing = app(RateTablePricing::class);

        if (! $pricing->canCarry($carrier, $parcels)) {
            return null;
        }

        $live = $this->liveQuote($carrier, $cart, $parcels);

        if ($live !== null) {
            return ['amount' => $live, 'desi_milli' => null, 'source' => 'api'];
        }

        $table = $pricing->price($carrier, (int) $cart->zone_id, (string) $cart->currency_code, (int) ($carrier->desi_divisor ?? $this->settings->desi_divisor), $parcels);

        return $table['amount'] === null ? null : ['amount' => $table['amount'], 'desi_milli' => $table['chargeable_milli'], 'source' => 'table'];
    }

    /**
     * The carrier's own price when its driver quotes (KRG-16); a failing or silent API falls back to the rate table.
     *
     * @param  list<Parcel>  $parcels
     */
    private function liveQuote(stdClass $carrier, Cart $cart, array $parcels): ?int
    {
        $driver = $this->carrierDrivers->find((string) $carrier->code_key);

        if (! $driver instanceof QuotesShipping) {
            return null;
        }

        $country = (string) DB::table('zone_countries')->where('zone_id', $cart->zone_id)->orderBy('id')->value('country_code');

        try {
            $amount = $driver->quote($parcels, $country, (string) $cart->currency_code);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return $amount === null || $amount < 0 ? null : $amount;
    }

    private function promotionKey(?string $couponCode): string
    {
        return hash('sha256', 'coupon:'.CouponCodeNormalizer::normalize((string) $couponCode));
    }

    /**
     * "Special shipping (long package)": the custom carrier with the configured fee; none when no custom carrier is active here
     * or the fee is 0 (= the price comes from an admin quote, so the customer is asked to get in touch and cannot pay for free, KRG-13).
     *
     * @return list<array<string, mixed>>
     */
    private function fallback(Cart $cart): array
    {
        $carrier = DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.code_key', ShippingCarrier::CUSTOM_CODE)->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $cart->zone_id)
            ->first(['c.id', 'c.code_key', 'c.name', 'z.transit_min_days', 'z.transit_max_days']);

        $fee = $this->settings->oversize_fee_minor;

        return $carrier === null || $fee <= 0 ? [] : [$this->row($carrier, $fee, 'fixed', false)];
    }

    /**
     * Samples only: the configured carrier and the per-currency envelope fee, no desi, once per order (KRG-14). The shop may let
     * samples ship free whatever the fee is (ADR-0832).
     *
     * @return list<array<string, mixed>>
     */
    private function sampleEnvelope(Cart $cart): array
    {
        $free = $this->settings->sample_shipping_free;
        $fee = $free ? 0 : ($this->settings->sample_envelope_fees[$cart->currency_code] ?? null);
        $code = $this->settings->sample_envelope_carrier;

        if (! is_int($fee) || $code === null) {
            return [];
        }

        $carrier = DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.code_key', $code)->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $cart->zone_id)
            ->first(['c.id', 'c.code_key', 'c.name', 'z.transit_min_days', 'z.transit_max_days']);

        return $carrier === null ? [] : [$this->row($carrier, $fee, 'fixed', $free || $fee === 0)];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(stdClass $carrier, int $amount, string $source, bool $free, ?int $desiMilli = null): array
    {
        return ['carrier_id' => (int) $carrier->id, 'code' => (string) $carrier->code_key, 'name' => (string) $carrier->name, 'amount' => $amount, 'transit_min' => (int) $carrier->transit_min_days, 'transit_max' => (int) $carrier->transit_max_days, 'source' => $source, 'free' => $free, 'desi_milli' => $desiMilli];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<Parcel>  $parcels  the packages the offers were priced with, kept on the quote (KRG-17)
     * @return list<ShippingOffer>
     */
    private function store(Cart $cart, array $rows, string $promotionKey, array $parcels): array
    {
        $snapshot = json_encode($this->parcelRows($parcels), JSON_THROW_ON_ERROR);
        $offers = [];
        $expires = now()->addMinutes($this->settings->quote_ttl_minutes);

        foreach ($rows as $row) {
            $publicId = Str::upper((string) Str::ulid());
            DB::table('shipping_quotes')->insert([
                'public_id' => $publicId, 'cart_id' => $cart->id, 'cart_version' => $cart->version, 'carrier_id' => $row['carrier_id'],
                'currency_code' => $cart->currency_code, 'amount_minor' => $row['amount'], 'transit_min_days' => $row['transit_min'], 'transit_max_days' => $row['transit_max'],
                'source' => $row['source'], 'chargeable_desi_milli' => $row['desi_milli'] ?? null, 'parcels_snapshot' => $snapshot, 'promotion_key' => $promotionKey, 'expires_at' => $expires, 'created_at' => now(),
            ]);
            $offers[] = new ShippingOffer($publicId, (string) $row['code'], (string) $row['name'], (int) $row['amount'], (string) $cart->currency_code, (int) $row['transit_min'], (int) $row['transit_max'], (string) $row['source'], (bool) $row['free']);
        }

        return $offers;
    }

    /**
     * Offers already stored for this cart version that have not expired, cheapest first: re-rendering the page reuses them.
     *
     * @return list<ShippingOffer>
     */
    private function stored(Cart $cart): array
    {
        $rows = DB::table('shipping_quotes as q')->join('shipping_carriers as c', 'c.id', '=', 'q.carrier_id')
            ->where('q.cart_id', $cart->id)->where('q.cart_version', $cart->version)->where('q.expires_at', '>', now())->orderBy('q.amount_minor')->orderBy('q.transit_max_days')
            ->get(['q.public_id', 'c.code_key', 'c.name', 'q.amount_minor', 'q.currency_code', 'q.transit_min_days', 'q.transit_max_days', 'q.source'])
            ->map(static fn (object $row): ShippingOffer => new ShippingOffer((string) $row->public_id, (string) $row->code_key, (string) $row->name, (int) $row->amount_minor, (string) $row->currency_code, (int) $row->transit_min_days, (int) $row->transit_max_days, (string) $row->source, (int) $row->amount_minor === 0))
            ->all();

        return array_values($rows);
    }

    private function forgetStaleOffers(Cart $cart, string $promotionKey): void
    {
        DB::table('shipping_quotes')->where('cart_id', $cart->id)->where(static function ($query) use ($cart, $promotionKey): void {
            $query->where('expires_at', '<=', now())->orWhere('cart_version', '!=', $cart->version)->orWhere('promotion_key', '!=', $promotionKey);
        })->delete();

        $this->forgetOffersOfChangedPackaging($cart);
    }

    /**
     * Packaging edited on a product does not touch the cart version, so an offer made with the old packages is dropped here (KRG-17).
     */
    private function forgetOffersOfChangedPackaging(Cart $cart): void
    {
        $quotes = DB::table('shipping_quotes')->where('cart_id', $cart->id)->get(['id', 'parcels_snapshot']);

        if ($quotes->isEmpty()) {
            return;
        }

        $current = $this->currentParcels($cart);
        $changed = $quotes->reject(fn (object $quote): bool => $this->samePackages($quote->parcels_snapshot, $current))->pluck('id')->all();

        if ($changed !== []) {
            DB::table('shipping_quotes')->whereIn('id', $changed)->delete();
        }
    }

    /**
     * The packages the cart would be quoted with now, in the shape kept on a quote; empty for a sample-only cart or one that falls back to special shipping.
     *
     * @return list<array{length_mm: int, width_mm: int, height_mm: int, weight_g: int}>
     */
    private function currentParcels(Cart $cart): array
    {
        if ($this->packages->isSampleOnly($cart)) {
            return [];
        }

        try {
            return $this->parcelRows($this->packages->parcels($cart));
        } catch (ShippingException) {
            return [];
        }
    }

    /**
     * @param  list<Parcel>  $parcels
     * @return list<array{length_mm: int, width_mm: int, height_mm: int, weight_g: int}>
     */
    private function parcelRows(array $parcels): array
    {
        return array_map(static fn (Parcel $parcel): array => ['length_mm' => $parcel->lengthMm, 'width_mm' => $parcel->widthMm, 'height_mm' => $parcel->heightMm, 'weight_g' => $parcel->weightG], $parcels);
    }

    /**
     * A quote without a stored snapshot predates the column and is trusted; the JSON column may reorder keys, so the comparison ignores their order.
     *
     * @param  list<array{length_mm: int, width_mm: int, height_mm: int, weight_g: int}>  $current
     */
    private function samePackages(mixed $snapshot, array $current): bool
    {
        if (! is_string($snapshot)) {
            return true;
        }

        $stored = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);

        $sorted = static fn (array $rows): array => array_map(static function (array $row): array {
            ksort($row);

            return $row;
        }, $rows);

        return is_array($stored) && $sorted($stored) === $sorted($current);
    }
}
