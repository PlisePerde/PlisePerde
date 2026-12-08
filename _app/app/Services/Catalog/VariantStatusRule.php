<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\VariantStatus;
use App\Models\ProductVariant;

/**
 * A variant nobody with `edit_prices` has priced stays archived: it must never become buyable at 0 (the price is the only thing
 * that makes it sellable, so the status is locked together with it).
 */
final class VariantStatusRule
{
    public function isLocked(?ProductVariant $variant, bool $mayPrice): bool
    {
        return ! $mayPrice && (! $variant instanceof ProductVariant || $variant->base_price_minor === 0);
    }

    /**
     * The status a new variant starts in.
     */
    public function initial(bool $mayPrice, mixed $requested): VariantStatus
    {
        if (! $mayPrice) {
            return VariantStatus::Archived;
        }

        if ($requested instanceof VariantStatus) {
            return $requested;
        }

        return (is_string($requested) ? VariantStatus::tryFrom($requested) : null) ?? VariantStatus::Active;
    }
}
