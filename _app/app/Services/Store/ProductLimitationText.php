<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Services\Localization\SizeFormatter;
use App\Services\Production\SizeTolerance;

/**
 * Fills the size words of the "What you need to know" text of a made-to-measure product from the product's own settings, so the
 * text never disagrees with the specifications tab or the facts under the picture: `:width_range`, `:height_range`, `:min_area`
 * (the area below which the price is worked out for this area) and `:tolerance`. A word the product has no value for stays out.
 */
final readonly class ProductLimitationText
{
    /** @var list<string> the words an editor may write in the text */
    public const array TOKENS = [':width_range', ':height_range', ':min_area', ':tolerance'];

    public function __construct(private SizeFormatter $sizes, private SizeTolerance $tolerance) {}

    public function fill(?string $text, Product $product, string $locale): ?string
    {
        if ($text === null || ! str_contains($text, ':')) {
            return $text;
        }

        return strtr($text, $this->values($product, $locale));
    }

    /**
     * @return array<string, string>
     */
    private function values(Product $product, string $locale): array
    {
        [$minWidth, $maxWidth, $minHeight, $maxHeight] = array_map($product->measure(...), ['min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm']);
        $area = (int) $product->min_billable_area_mm2;
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 2);

        return [
            ':width_range' => $minWidth !== null && $maxWidth !== null ? $this->sizes->centimetreRange($minWidth, $maxWidth, $locale) : '',
            ':height_range' => $minHeight !== null && $maxHeight !== null ? $this->sizes->centimetreRange($minHeight, $maxHeight, $locale) : '',
            ':min_area' => $area > 0 ? $formatter->format($area / 1_000_000).' m²' : '',
            ':tolerance' => $product->type->requiresDimensions() ? '±'.$this->tolerance->forProduct($product).' mm' : '',
        ];
    }
}
