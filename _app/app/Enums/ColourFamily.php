<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The colour group a fabric belongs to, so that a long list of fabrics can be narrowed by colour (W-07).
 */
enum ColourFamily: string implements HasLabel
{
    use HasTranslatedLabel;
    case White = 'white';
    case Cream = 'cream';
    case Beige = 'beige';
    case Brown = 'brown';
    case Grey = 'grey';
    case Black = 'black';
    case Blue = 'blue';
    case Green = 'green';
    case Yellow = 'yellow';
    case Orange = 'orange';
    case Red = 'red';
    case Pink = 'pink';
    case Purple = 'purple';
    case Patterned = 'patterned';

    public static function labelGroup(): string
    {
        return 'wizard_choices.colour_families';
    }
}
