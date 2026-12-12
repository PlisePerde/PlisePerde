<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/** What the person answered when the app asked to send notifications. */
enum PushPermission: string
{
    use ListsValues;

    case Granted = 'granted';
    case Denied = 'denied';
    case Unknown = 'unknown';
}
