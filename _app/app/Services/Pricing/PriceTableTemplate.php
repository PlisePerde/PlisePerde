<?php

declare(strict_types=1);

namespace App\Services\Pricing;

/**
 * The empty grid the panel offers as a starting file (pricing-engine.md §3): widths in the first row, heights in the first
 * column, amounts as decimal text. Spreadsheet programs open it with the Turkish list separator.
 */
final class PriceTableTemplate
{
    private const string BOM = "\u{FEFF}";

    public function csv(): string
    {
        /** @var list<int> $widths */
        $widths = config()->array('pricing.template_widths_mm');
        /** @var list<int> $heights */
        $heights = config()->array('pricing.template_heights_mm');
        $lines = [implode(';', ['boy\\en', ...$widths])];

        foreach ($heights as $height) {
            $lines[] = implode(';', [$height, ...array_fill(0, count($widths), config()->string('pricing.template_amount'))]);
        }

        return self::BOM.implode("\r\n", $lines)."\r\n";
    }
}
