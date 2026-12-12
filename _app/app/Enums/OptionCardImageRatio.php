<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The shape of the picture on an option card in the product wizard (option group, card display mode).
 */
enum OptionCardImageRatio: string implements HasLabel
{
    use HasTranslatedLabel;
    case Square = 'square';
    case Landscape = 'landscape';

    public static function labelGroup(): string
    {
        return 'admin.catalog.card_image_ratios';
    }
}
