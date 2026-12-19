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

    /**
     * The ready-made sizes of the prices page's price map, "width x height" in centimetres; the first one is the opening size (ADR-0826).
     *
     * @var list<string>
     */
    public array $atlas_sizes = [];

    /** The window the prices page's price receipt prices line by line, "width x height" in centimetres (ADR-0840). */
    public string $receipt_size = '87x143';

    /** The value key of the mounting option the price receipt carries; the product's default mounting when it does not offer it. */
    public string $receipt_mounting = 'adhesive';

    /**
     * The widths and the heights of the prices page's width × height price grid, in centimetres (ADR-0840).
     *
     * @var list<int>
     */
    public array $grid_widths_cm = [];

    /** @var list<int> */
    public array $grid_heights_cm = [];

    /**
     * The windows the price calculator page prices step by step in its example table, "width x height" in centimetres (ADR-0841).
     *
     * @var list<string>
     */
    public array $calculator_examples = [];

    public static function group(): string
    {
        return 'pricing';
    }
}
