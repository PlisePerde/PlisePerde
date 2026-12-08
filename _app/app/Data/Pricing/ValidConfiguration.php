<?php

declare(strict_types=1);

namespace App\Data\Pricing;

use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;

/**
 * A configuration that passed ConfigurationValidator; the only input PricingService accepts (FYT-12).
 */
final readonly class ValidConfiguration
{
    /**
     * @param  list<Option>  $options  chosen values of visible groups
     */
    public function __construct(
        public Product $product,
        public ProductVariant $variant,
        public ?int $widthMm,
        public ?int $heightMm,
        public array $options,
        public int $quantity,
    ) {}

    /**
     * @return list<int>
     */
    public function optionIds(): array
    {
        return array_map(static fn (Option $option): int => $option->id, $this->options);
    }
}
