<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Enums\ProductType;
use App\Enums\VariantStatus;
use App\Settings\ShippingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Condition 9: a made-to-measure product can be packed (packaging data and a package allowance) and every active variant of a standard product has its package sizes and weight, otherwise the cart cannot
 * quote a shipment for it (TD-017; PackageCalculator::measuredParcel).
 */
final readonly class PackagingConditions
{
    public function __construct(private ShippingSettings $shipping) {}

    /**
     * @return list<PublicationFailure>
     */
    public function failures(PublicationCandidate $candidate): array
    {
        $product = $candidate->product;

        if ($product->exists && $product->type === ProductType::Standard) {
            return $this->variantFailures($product->id);
        }

        if (! $product->exists || $product->type !== ProductType::MadeToMeasure) {
            return [];
        }

        if (! DB::table('product_packaging')->where('product_id', $product->id)->exists()) {
            return [new PublicationFailure(9, 'packaging_missing')];
        }

        $hasAllowance = $product->package_padding_mm !== null || $this->shipping->package_allowance_mm !== null;

        return $hasAllowance ? [] : [new PublicationFailure(9, 'package_allowance_missing')];
    }

    /**
     * A standard product ships in one box per variant card, so every active variant needs its sizes and weight (PackageCalculator::packLines).
     *
     * @return list<PublicationFailure>
     */
    private function variantFailures(int $productId): array
    {
        $bare = DB::table('product_variants')->where('product_id', $productId)->where('status', VariantStatus::Active->value)
            ->where(static fn ($query) => $query->whereNull('package_length_mm')->orWhereNull('package_width_mm')->orWhereNull('package_height_mm')->orWhereNull('weight_g'))->exists();

        return $bare ? [new PublicationFailure(9, 'variant_package_missing')] : [];
    }
}
