<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PricingStrategy: string implements HasLabel
{
    use HasTranslatedLabel;
    case Area = 'area';
    case Matrix = 'matrix';
    case Fixed = 'fixed';

    public static function labelGroup(): string
    {
        return 'admin.catalog.strategy_options';
    }
}
