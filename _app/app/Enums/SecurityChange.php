<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The account changes a member is warned about (MUS-69).
 */
enum SecurityChange: string
{
    case Password = 'password';
    case Email = 'email';
    case Phone = 'phone';
}
