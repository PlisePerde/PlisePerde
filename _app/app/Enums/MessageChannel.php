<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

enum MessageChannel: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Email = 'email';
    case Sms = 'sms';
    case Whatsapp = 'whatsapp';

    public static function labelGroup(): string
    {
        return 'admin.notifications.channels';
    }
}
