<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle of a production recipe (`recipes.status`).
 */
enum RecipeStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Draft = 'draft';
    case Active = 'active';
    case Superseded = 'superseded';

    public static function labelGroup(): string
    {
        return 'admin.recipes.statuses';
    }
}
