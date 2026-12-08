<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum WarrantyComponent: string implements HasLabel
{
    use HasTranslatedLabel;
    case Motor = 'motor';
    case Mechanism = 'mechanism';
    case Fabric = 'fabric';
    case Profile = 'profile';

    public static function labelGroup(): string
    {
        return 'admin.warranty.components';
    }
}
