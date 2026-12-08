<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Why an outgoing message was sent (`message_logs.purpose`): commercial messages need marketing consent.
 */
enum MessageLogPurpose: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Transactional = 'transactional';
    case Commercial = 'commercial';

    public static function labelGroup(): string
    {
        return 'admin.notifications.kinds';
    }
}
