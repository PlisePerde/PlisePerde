<?php

declare(strict_types=1);

namespace App\Enums;

enum CartStatus: string
{
    case Active = 'active';
    case CheckingOut = 'checking_out';
    case Converted = 'converted';
    case Merged = 'merged';
    case Expired = 'expired';
}
