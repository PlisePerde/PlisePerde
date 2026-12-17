<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Settings\ServiceSettings;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Launch gaps that stop a cart from getting any shipping offer: a published standard product whose active variant has no package
 * sizes or weight, and fabric samples on sale without the sample envelope carrier and fee (the checkout shows "no shipping" then).
 */
final readonly class ShippingDataCheck
{
    public function __construct(private ShippingSettings $shipping, private ServiceSettings $services) {}

    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        $bare = DB::table('product_variants as v')->join('products as p', 'p.id', '=', 'v.product_id')
            ->where('p.type', ProductType::Standard->value)->where('p.status', PublicationStatus::Published->value)->where('v.status', VariantStatus::Active->value)
            ->where(static fn ($query) => $query->whereNull('v.package_length_mm')->orWhereNull('v.package_width_mm')->orWhereNull('v.package_height_mm')->orWhereNull('v.weight_g'))
            ->count();

        if ($bare > 0) {
            $problems[] = "Active variants of published standard products without package sizes or weight: {$bare}. A cart holding them gets no shipping offer.";
        }

        if ($this->services->sample_enabled === true && $this->samplesArePublished() && ! $this->envelopeIsSet()) {
            $problems[] = 'Fabric samples are on sale but shipping.sample_envelope_carrier or shipping.sample_envelope_fees is empty: a sample-only cart gets no shipping offer.';
        }

        return $problems;
    }

    private function samplesArePublished(): bool
    {
        return DB::table('products')->where('type', ProductType::FabricSample->value)->where('status', PublicationStatus::Published->value)->exists();
    }

    private function envelopeIsSet(): bool
    {
        // With free sample shipping on, the envelope needs only its carrier: the quote charges nothing (ADR-0832).
        return $this->shipping->sample_envelope_carrier !== null && ($this->shipping->sample_shipping_free || (array) $this->shipping->sample_envelope_fees !== []);
    }
}
