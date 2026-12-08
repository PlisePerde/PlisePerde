<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum LightTransmission: string implements HasLabel
{
    use HasTranslatedLabel;
    case Sheer = 'sheer';
    case SemiBlackout = 'semi_blackout';
    case Blackout = 'blackout';

    public static function labelGroup(): string
    {
        return 'admin.catalog.light_options';
    }
}
