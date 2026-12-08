<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * How a zone taxes its orders (`zones.tax_mode`, `orders.tax_mode`): the home market's VAT, an exemption, or rules set per zone.
 */
enum TaxMode: string implements HasLabel
{
    use HasTranslatedLabel;
    case Domestic = 'domestic';
    case Exempt = 'exempt';
    case Custom = 'custom';

    public static function labelGroup(): string
    {
        return 'product_tax.modes';
    }
}
