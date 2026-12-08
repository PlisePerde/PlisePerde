<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentOutcome: string
{
    case Captured = 'captured';
    case Declined = 'declined';
    case LateCapture = 'late_capture';
    case Unknown = 'unknown';
}
