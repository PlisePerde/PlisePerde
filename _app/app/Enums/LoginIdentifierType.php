<?php

declare(strict_types=1);

namespace App\Enums;

enum LoginIdentifierType: string
{
    case Email = 'email';
    case DealerCode = 'dealer_code';
    case Phone = 'phone';
}
