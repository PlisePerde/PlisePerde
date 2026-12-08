<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\ValidConfiguration;
use App\Models\Option;

/**
 * The identity of a configured line: product, variant, size and the chosen option values. Same hash means the same
 * line, so quantities add up; a different size or option is a new line (SCO-01).
 */
final class ConfigurationHash
{
    public const int VERSION = 1;

    /**
     * @return array{product: int, variant: int, width_mm: int|null, height_mm: int|null, options: list<int>}
     */
    public function document(ValidConfiguration $configuration): array
    {
        $options = array_map(static fn (Option $option): int => $option->id, $configuration->options);
        sort($options);

        return [
            'product' => $configuration->product->id,
            'variant' => $configuration->variant->id,
            'width_mm' => $configuration->widthMm,
            'height_mm' => $configuration->heightMm,
            'options' => $options,
        ];
    }

    public function of(ValidConfiguration $configuration): string
    {
        return hash('sha256', json_encode($this->document($configuration), JSON_THROW_ON_ERROR));
    }
}
