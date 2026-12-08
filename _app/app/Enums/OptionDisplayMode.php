<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum OptionDisplayMode: string implements HasLabel
{
    use HasTranslatedLabel;
    case List = 'list';
    case Swatch = 'swatch';
    case Card = 'card';

    public static function labelGroup(): string
    {
        return 'admin.catalog.display_options';
    }
}
