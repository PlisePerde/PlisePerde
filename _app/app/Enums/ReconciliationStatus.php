<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ReconciliationStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    /** Found and nobody has looked at it yet. */
    case Open = 'open';

    /** A member of staff took it over and wrote why; the alert stops, the finding stays until the numbers agree. */
    case Acknowledged = 'acknowledged';

    /** A later run no longer finds the difference. */
    case Resolved = 'resolved';

    public static function labelGroup(): string
    {
        return 'admin_ops.reconciliation.statuses';
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'danger',
            self::Acknowledged => 'warning',
            self::Resolved => 'success',
        };
    }
}
