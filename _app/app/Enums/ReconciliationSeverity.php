<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReconciliationSeverity: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    /** A reminder; nothing is wrong with money, stock or documents yet. */
    case Info = 'info';

    /** A difference that needs a look within days. */
    case Warning = 'warning';

    /** Money, stock or tax figures disagree; staff look at it first. */
    case Critical = 'critical';

    public static function labelGroup(): string
    {
        return 'admin_ops.reconciliation.severities';
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Info => 'gray',
            self::Warning => 'warning',
            self::Critical => 'danger',
        };
    }
}
