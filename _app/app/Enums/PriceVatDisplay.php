<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a price is listed: with VAT in it, or net with "+ VAT" beside it. What the customer pays is the same either way.
 */
enum PriceVatDisplay: string
{
    case Included = 'included';
    case Excluded = 'excluded';

    public function label(): string
    {
        return (string) __('order_ops.vat_display.options.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(array_column(self::cases(), 'value'), array_map(static fn (self $case): string => $case->label(), self::cases()));
    }
}
