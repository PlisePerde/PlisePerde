<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class PricingSettings extends Settings
{
    public int $max_quantity;

    /** Each side of a made-to-measure size is priced rounded up to a multiple of this many millimetres. */
    public int $size_step_mm;

    /** Sizes up to this area (mm²) cost the flat one-square-metre price; above it the price follows the area. */
    public int $flat_price_area_mm2;

    public static function group(): string
    {
        return 'pricing';
    }
}
