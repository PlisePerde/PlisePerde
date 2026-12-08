<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of a calendar holiday (`holidays.kind`).
 */
enum HolidayKind: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Public = 'public';
    case Religious = 'religious';
    case Company = 'company';

    public static function labelGroup(): string
    {
        return 'admin.calendar.kinds';
    }
}
