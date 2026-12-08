<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * How the person who made a data-subject request is answered.
 */
enum PrivacyAnswerChannel: string
{
    use ListsValues;

    case Email = 'email';
    /** Answered outside the system (registered post, by hand); staff record what was written. */
    case Offline = 'offline';
}
