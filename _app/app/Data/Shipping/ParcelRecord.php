<?php

declare(strict_types=1);

namespace App\Data\Shipping;

/**
 * The package as it is saved on a shipment: its measures, the desi divisor it was priced with and the shop's own cost.
 */
final readonly class ParcelRecord
{
    public function __construct(public Parcel $parcel, public ?int $volumetricDivisor = null, public ?int $costMinor = null) {}

    /**
     * Desi in thousandths (2.773 desi = 2773), rounded up; null without a divisor.
     */
    public function desiMilli(): ?int
    {
        if ($this->volumetricDivisor === null || $this->volumetricDivisor <= 0) {
            return null;
        }

        return intdiv($this->parcel->lengthMm * $this->parcel->widthMm * $this->parcel->heightMm + $this->volumetricDivisor - 1, $this->volumetricDivisor);
    }

    /**
     * @return array<string, int|null>
     */
    public function columns(): array
    {
        return ['length_mm' => $this->parcel->lengthMm, 'width_mm' => $this->parcel->widthMm, 'height_mm' => $this->parcel->heightMm, 'weight_g' => $this->parcel->weightG, 'volumetric_divisor' => $this->volumetricDivisor, 'desi_milli' => $this->desiMilli(), 'shipping_cost_minor' => $this->costMinor];
    }
}
