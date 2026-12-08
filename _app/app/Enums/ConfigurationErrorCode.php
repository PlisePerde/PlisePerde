<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Reasons a product configuration is refused (catalog.md §3.2); each code has a translation key store.configuration.{code}.
 */
enum ConfigurationErrorCode: string
{
    case ProductUnavailable = 'product_unavailable';
    case VariantInvalid = 'variant_invalid';
    case SizeRequired = 'size_required';
    case SizeOutOfRange = 'size_out_of_range';
    case AreaTooLarge = 'area_too_large';
    case OptionMissing = 'option_missing';
    case OptionNotAllowed = 'option_not_allowed';
    case OptionRequires = 'option_requires';
    case OptionExcluded = 'option_excluded';
    case DimensionMin = 'dimension_min';
    case DimensionMax = 'dimension_max';
    case QuantityOutOfRange = 'quantity_out_of_range';
    /** The product is not sold in the cart's zone (BLG-10). */
    case NotSoldInRegion = 'not_sold_in_region';
    /** The unit price is above the business limit (FYT-06). */
    case PriceTooHigh = 'price_too_high';
}
