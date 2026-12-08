<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class CatalogSettings extends Settings
{
    public int $price_history_days;

    public int $dimension_input_decimals;

    public bool $three_point_measurement_enabled;

    /** @var list<string> units offered next to centimetres: "mm", "in" (W-09) */
    public array $size_units;

    /** A drawing of the window in the chosen proportion and colours beside the configurator (W-12). */
    public bool $wizard_preview_enabled;

    /** @var list<string> the sort choices of the lists in order; empty offers all (P-04) */
    public array $listing_sorts;

    public int $wizard_price_debounce_ms;

    public static function group(): string
    {
        return 'catalog';
    }
}
