<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * `users.status` (MUS-90). Only an active account can sign in. A suspended account (staff who left) keeps its history and can be
 * reactivated by staff; an anonymised one (KVKK erasure) never can again. A user row is never deleted (SCR-12).
 */
enum UserStatus: string
{
    use ListsValues;

    case Active = 'active';
    case Suspended = 'suspended';
    case Anonymized = 'anonymized';
}
