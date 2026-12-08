<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * The part of a product a recipe line takes its material for (`recipe_lines.material_role`).
 */
enum RecipeMaterialRole: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Fabric = 'fabric';
    case TopProfile = 'top_profile';
    case BottomProfile = 'bottom_profile';

    public static function labelGroup(): string
    {
        return 'admin.recipes.roles';
    }
}
