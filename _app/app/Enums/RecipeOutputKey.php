<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * The computed quantity a recipe line produces (`recipe_lines.output_key`).
 */
enum RecipeOutputKey: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case FabricCutLength = 'fabric_cut_length';
    case ProfileCutLength = 'profile_cut_length';
    case HoleCount = 'hole_count';

    public static function labelGroup(): string
    {
        return 'admin.recipes.outputs';
    }
}
