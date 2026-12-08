<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum OptionSelectionMode: string implements HasLabel
{
    use HasTranslatedLabel;
    case Single = 'single';
    case Multiple = 'multiple';

    public static function labelGroup(): string
    {
        return 'admin.catalog.selection_options';
    }
}
