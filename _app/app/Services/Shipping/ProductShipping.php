<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Shipping\Parcel;
use App\Enums\ProductType;
use App\Exceptions\Shipping\ShippingException;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingCarrier;
use App\Models\Zone;
use App\Services\Cache\RequestMemo;
use App\Services\Catalog\DefaultVariant;
use App\Services\Pricing\PriceDisplay;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What it costs to ship one unit of a product in its starting size to a zone, as far as the shop's own set-up says it
 * (ADR-0753). The product page, the JSON-LD offer and the Merchant feed read this one answer. Nothing is guessed: without a
 * certain free shipping and without a carrier rate that covers the package there is no answer. No carrier API is called.
 */
final readonly class ProductShipping
{
    /** Large enough that a rate with decimals survives the rounding of a probe. */
    private const int RATE_PROBE_MINOR = 1_000_000;

    public function __construct(
        private ProductFreeShipping $freeShipping,
        private PriceDisplay $display,
        private PackageCalculator $packages,
        private RateTablePricing $pricing,
        private CarrierRegistry $drivers,
        private ShippingSettings $settings,
        private DefaultVariant $defaultVariant,
        private RequestMemo $memo,
    ) {}

    /**
     * The fee the customer pays, VAT included, in the zone's currency: 0 when shipping is certainly free; null when unknown.
     *
     * @param  int  $unitNetMinor  the net price of the unit in the base currency
     */
    /**
     * What the sample envelope costs in a zone, as the cart quotes it for samples only (KRG-14): free when the shop says so
     * (ADR-0832), else the fee of the zone's currency. Null where the envelope's carrier does not serve the zone, or no fee is set:
     * nothing can then be promised there.
     */
    public function sampleEnvelopeFee(Zone $zone): ?int
    {
        $code = $this->settings->sample_envelope_carrier;
        $served = $code !== null && DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.code_key', $code)->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $zone->id)->exists();

        if (! $served) {
            return null;
        }

        return $this->settings->sample_shipping_free ? 0 : ($this->settings->sample_envelope_fees[$zone->currency_code] ?? null);
    }

    public function unitFee(Product $product, int $unitNetMinor, Zone $zone, ?ProductVariant $variant = null): ?int
    {
        if ($product->type === ProductType::Service) {
            return null;
        }

        if ($product->type === ProductType::FabricSample) {
            return $this->sampleEnvelopeFee($zone);
        }

        // The cart measures the threshold against the total with VAT, so a unit that reaches it either way ships free.
        if ($this->freeShipping->applies($unitNetMinor, $zone->currency_code) || $this->freeShipping->applies($this->display->gross($unitNetMinor, $product, $zone), $zone->currency_code)) {
            return 0;
        }

        $parcels = $this->parcels($product, $variant);

        if ($parcels === []) {
            return null;
        }

        $amounts = [];

        foreach ($this->carriers($zone->id) as $carrier) {
            $amount = $this->pricing->price($carrier, $zone->id, $zone->currency_code, (int) ($carrier->desi_divisor ?? $this->settings->desi_divisor), $parcels)['amount'];

            if ($amount !== null) {
                $amounts[] = $amount;
            }
        }

        return $amounts === [] ? null : $this->withTax(min($amounts), $product, $zone);
    }

    /**
     * The shop-wide conditions of a zone: the free shipping threshold and, where one flat price with VAT is set up, what an
     * order below it pays. Weight and desi tariffs depend on the package and are stated per product only.
     *
     * @return array{threshold_minor: int|null, flat_minor: int|null}
     */
    public function zoneTerms(Zone $zone): array
    {
        $threshold = $this->freeShipping->thresholdFor($zone->currency_code);
        $flat = [];

        if ($this->settings->rates_include_tax) {
            foreach ($this->carriers($zone->id) as $carrier) {
                $rows = DB::table('shipping_rates')->where('carrier_id', $carrier->id)->where('zone_id', $zone->id)->where('currency_code', $zone->currency_code)->get(['basis', 'amount_minor']);

                if ($rows->isNotEmpty() && $rows->every(static fn (stdClass $row): bool => $row->basis === 'fixed')) {
                    $flat[] = (int) $rows->min('amount_minor');
                }
            }
        }

        return ['threshold_minor' => $threshold, 'flat_minor' => $flat === [] ? null : min($flat)];
    }

    /**
     * @return list<Parcel>
     */
    private function parcels(Product $product, ?ProductVariant $variant): array
    {
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        if ($product->type->requiresDimensions() && ($width === null || $height === null)) {
            return [];
        }

        $variant ??= $this->defaultVariant->of($product->id);

        return $this->memo->remember('shipping:parcels:'.$product->id.':'.($variant->id ?? 0).':'.$width.'x'.$height, fn (): array => $this->pack($product, $variant, $width, $height));
    }

    /**
     * @return list<Parcel>
     */
    private function pack(Product $product, ?ProductVariant $variant, ?int $width, ?int $height): array
    {
        try {
            return $this->packages->packLines([(object) [
                'product_id' => $product->id, 'width_mm' => $width, 'height_mm' => $height, 'quantity' => 1, 'type' => $product->type->value,
                'package_padding_mm' => $product->getAttribute('package_padding_mm'), 'package_length_mm' => $variant?->package_length_mm,
                'package_width_mm' => $variant?->package_width_mm, 'package_height_mm' => $variant?->package_height_mm, 'weight_g' => $variant?->weight_g,
            ]]);
        } catch (ShippingException) {
            return [];
        }
    }

    /**
     * The carriers that may be sold in the zone; the test carrier is never told to anybody.
     *
     * @return list<stdClass>
     */
    private function carriers(int $zoneId): array
    {
        /** @var list<stdClass> $rows */
        $rows = $this->memo->remember('shipping:carriers:'.$zoneId, static fn (): array => DB::table('shipping_carriers as c')->join('shipping_carrier_zones as z', 'z.carrier_id', '=', 'c.id')
            ->where('c.is_active', true)->where('z.is_active', true)->where('z.zone_id', $zoneId)->whereNotIn('c.code_key', [ShippingCarrier::CUSTOM_CODE, 'fake'])
            ->orderBy('c.sort_order')->orderBy('c.id')->get(['c.id', 'c.code_key', 'c.desi_divisor', 'c.max_length_mm', 'c.max_weight_g', 'c.rounding'])->all());

        return array_values(array_filter($rows, fn (stdClass $carrier): bool => $this->drivers->usable((string) $carrier->code_key)));
    }

    private function withTax(int $amountMinor, Product $product, Zone $zone): ?int
    {
        if ($this->settings->rates_include_tax || $zone->tax_mode === 'exempt') {
            return $amountMinor;
        }

        $tax = $this->display->taxOf(self::RATE_PROBE_MINOR, $product, $zone);

        return $tax === null ? null : $amountMinor + intdiv($amountMinor * $tax + intdiv(self::RATE_PROBE_MINOR, 2), self::RATE_PROBE_MINOR);
    }
}
