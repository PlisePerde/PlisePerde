<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * What a stock material is (`materials.kind`); the labels live in `admin.materials.kinds`.
 */
enum MaterialKind: string implements HasLabel
{
    use HasTranslatedLabel;
    case Fabric = 'fabric';
    case Profile = 'profile';
    case Mechanism = 'mechanism';
    case Component = 'component';
    case Accessory = 'accessory';
    case Packaging = 'packaging';
    case FinishedGood = 'finished_good';

    public static function labelGroup(): string
    {
        return 'admin.materials.kinds';
    }
}
