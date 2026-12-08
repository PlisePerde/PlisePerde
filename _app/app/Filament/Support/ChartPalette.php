<?php

declare(strict_types=1);

namespace App\Filament\Support;

/**
 * The categorical colours of every chart widget, in a fixed order (the dataviz reference palette; never cycled): a ninth category
 * is folded into "other", which wears the neutral gray.
 */
final class ChartPalette
{
    /** The most categories a chart draws before the rest is folded into "other". */
    public const int MAX_CATEGORIES = 6;

    public static function at(int $index): string
    {
        return config()->array('dashboard.chart_colors.series')[$index] ?? self::other();
    }

    public static function other(): string
    {
        return config()->string('dashboard.chart_colors.other');
    }

    public static function first(): string
    {
        return self::at(0);
    }

    public static function separator(): string
    {
        return config()->string('dashboard.chart_colors.separator');
    }
}
