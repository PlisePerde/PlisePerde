<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Product;
use App\Services\Localization\SizeFormatter;

/**
 * The default size a made-to-measure card price belongs to, written beside "starting price" so it is not read as the final
 * price (MSF-24). Other products have no size.
 */
final readonly class CardSize
{
    public function __construct(private SizeFormatter $sizes) {}

    public function of(Product $product, string $locale): ?string
    {
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        return $product->type->isWithdrawalExempt() && $width !== null && $height !== null ? $this->sizes->centimetreSize($width, $height, $locale) : null;
    }
}
