<?php

declare(strict_types=1);

return [
    // Minor units in one whole unit of the shop's money (kuruş in a lira): the one place a whole-unit input such as the price filter becomes minor units (AGENTS rule 7, ADR-0120).
    'minor_per_unit' => 100,

    /** Integer rounding mode of every ratio calculation: half_up or half_even (FYT-08, Q-41 recommendation). */
    'rounding_mode' => env('PRICING_ROUNDING_MODE', 'half_up'),

    /** Raised whenever rounding, step order, allocation or FX rounding rules change (FYT-11). */
    // 2: the entered size is rounded up to the size step and priced flat up to one square metre (ADR-0027).
    'policy_version' => 2,

    /** Business limits (FYT-06). Quantity upper bound comes from the pricing.max_quantity setting. */
    'max_dimension_mm' => 10000,
    'max_unit_minor' => 1_000_000_000_000,

    /** A bulk change that moves any price by more than this many basis points (2500 = 25 %) asks for its own confirmation. */
    'bulk_confirm_change_bp' => 2500,

    /** A price table file is a grid of a few hundred cells; a bigger file is refused before it is read (zip bomb, memory). */
    'import_max_bytes' => 2_000_000,
    'import_max_rows' => 5000,

    // The grid of the downloadable template (steps in mm); the amount cell shows the accepted text format.
    'template_widths_mm' => [600, 800, 1000, 1200, 1400],
    'template_heights_mm' => [1000, 1200, 1500, 2000],
    'template_amount' => '1230,00',

    /** 1 square metre in mm² (ADR-0010). */
    'square_metre_mm2' => 1_000_000,

    // Putting a price table in force warns when one cell rises or falls by more than this (basis points).
    'activation_warning_bp' => 2500,
];
