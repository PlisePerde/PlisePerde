<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum VariantStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    case Active = 'active';
    case Archived = 'archived';

    public static function labelGroup(): string
    {
        return 'admin.catalog.variant_status';
    }
}
