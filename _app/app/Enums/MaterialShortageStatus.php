<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Life of a backorder line (`material_shortages.status`, STK-34): waiting for stock, served, or withdrawn.
 */
enum MaterialShortageStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Open = 'open';
    case Covered = 'covered';
    case Cancelled = 'cancelled';

    public static function labelGroup(): string
    {
        return 'shortage_admin.statuses';
    }
}
