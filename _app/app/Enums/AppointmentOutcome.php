<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Commercial result recorded on a visit appointment (`appointments.outcome`).
 */
enum AppointmentOutcome: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case OrderPlaced = 'order_placed';
    case NoSale = 'no_sale';

    public static function labelGroup(): string
    {
        return 'admin.appointments.outcomes';
    }
}
