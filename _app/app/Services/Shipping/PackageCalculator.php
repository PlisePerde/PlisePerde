<?php

declare(strict_types=1);

namespace App\Services\Shipping;

use App\Data\Shipping\Parcel;
use App\Exceptions\Shipping\ShippingException;
use App\Models\Cart;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Builds the packages of a cart or an order and the chargeable value of a package for one carrier (KRG-05…KRG-12, KRG-24).
 * A made-to-measure package's length = width + packaging allowance, its cross-section and weight come from product_packaging. Desi is kept in thousandths (2.773 desi = 2773); no float is used.
 */
final readonly class PackageCalculator
{
    public function __construct(private ShippingSettings $settings) {}

    /**
     * The default packaging of a cart (KRG-24): every made-to-measure unit is its own package; standard and sample lines
     * share one box with the sizes of their variant cards (KRG-08).
     *
     * @return list<Parcel> empty when the cart has nothing to ship (services only)
     *
     * @throws ShippingException a shippable line the package model cannot describe
     */
    public function parcels(Cart $cart): array
    {
        $items = DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->leftJoin('product_variants as v', 'v.id', '=', 'i.variant_id')->where('i.cart_id', $cart->id)->orderBy('i.id')
            ->get(['i.product_id', 'i.width_mm', 'i.height_mm', 'i.quantity', 'p.type', 'p.package_padding_mm', 'v.package_length_mm', 'v.package_width_mm', 'v.package_height_mm', 'v.weight_g']);

        return $this->packLines($items->all());
    }

    /**
     * Packs lines that carry product_id, width_mm, height_mm, quantity, type, package_padding_mm and the variant's package
     * sizes; the cart and the order's packing screen share this one rule.
     *
     * @param  array<int, stdClass>  $lines
     * @return list<Parcel>
     *
     * @throws ShippingException
     */
    public function packLines(array $lines): array
    {
        $parcels = [];
        $boxed = [];

        foreach ($lines as $line) {
            if ($line->type === 'service') {
                continue;
            }

            if ($line->type === 'made_to_measure') {
                $parcel = $this->measuredParcel($line);

                for ($unit = 0; $unit < (int) $line->quantity; $unit++) {
                    $parcels[] = $parcel;
                }

                continue;
            }

            if ($line->package_length_mm !== null && $line->package_width_mm !== null && $line->package_height_mm !== null && $line->weight_g !== null) {
                $boxed[] = $line;
            } elseif ($line->type !== 'fabric_sample') {
                // A sample without card sizes travels inside the other packages; a standard product cannot be priced without them.
                throw ShippingException::missingPackageData((int) $line->product_id);
            }
        }

        if ($boxed !== []) {
            $parcels[] = $this->sharedBox($boxed);
        }

        return $parcels;
    }

    private function measuredParcel(stdClass $line): Parcel
    {
        $packaging = DB::table('product_packaging')->where('product_id', $line->product_id)->first();
        $allowance = $line->package_padding_mm ?? $this->settings->package_allowance_mm;

        if ($packaging === null || $allowance === null) {
            throw ShippingException::missingPackageData((int) $line->product_id);
        }

        $areaMm2 = (int) $line->width_mm * (int) $line->height_mm;
        $weight = (int) $packaging->base_weight_g + intdiv((int) $packaging->weight_per_m2_g * $areaMm2 + 999_999, 1_000_000);

        return new Parcel((int) $line->width_mm + (int) $allowance, (int) $packaging->section_width_mm, (int) $packaging->section_height_mm, $weight);
    }

    /**
     * One box holding every unit of the boxed lines: as long and wide as the largest card, the heights stacked, the weights added.
     *
     * @param  non-empty-list<stdClass>  $lines
     */
    private function sharedBox(array $lines): Parcel
    {
        return new Parcel(
            max(array_map(static fn (stdClass $line): int => (int) $line->package_length_mm, $lines)),
            max(array_map(static fn (stdClass $line): int => (int) $line->package_width_mm, $lines)),
            array_sum(array_map(static fn (stdClass $line): int => (int) $line->package_height_mm * (int) $line->quantity, $lines)),
            array_sum(array_map(static fn (stdClass $line): int => (int) $line->weight_g * (int) $line->quantity, $lines)),
        );
    }

    /**
     * Whether the cart holds fabric samples and nothing else that ships (KRG-14).
     */
    public function isSampleOnly(Cart $cart): bool
    {
        $types = DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.cart_id', $cart->id)->distinct()->pluck('p.type')->all();
        $shippable = array_values(array_diff($types, ['service']));

        return $shippable !== [] && $shippable === ['fabric_sample'];
    }

    /**
     * Chargeable value in thousandths: the larger of the rounded desi and the rounded kilograms (KRG-12).
     */
    public function chargeableMilli(Parcel $parcel, int $divisor, string $rounding): int
    {
        $desiMilli = $this->ceilDiv($parcel->lengthMm * $parcel->widthMm * $parcel->heightMm, $divisor);

        return max($this->round($desiMilli, $rounding), $this->round($parcel->weightG, $rounding));
    }

    /**
     * Desi of a package in thousandths, before the carrier's rounding rule (KRG-09).
     */
    public function desiMilli(Parcel $parcel, int $divisor): int
    {
        return $this->ceilDiv($parcel->lengthMm * $parcel->widthMm * $parcel->heightMm, $divisor);
    }

    private function round(int $milli, string $rounding): int
    {
        return match ($rounding) {
            'ceil_integer' => $this->ceilDiv($milli, 1000) * 1000,
            'ceil_half' => $this->ceilDiv($milli, 500) * 500,
            default => $milli,
        };
    }

    private function ceilDiv(int $number, int $divisor): int
    {
        return intdiv($number + $divisor - 1, $divisor);
    }
}
