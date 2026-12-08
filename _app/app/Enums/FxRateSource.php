<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a stored exchange rate came from (`fx_rates.source`).
 */
enum FxRateSource: string
{
    case Manual = 'manual';
    case TcmbEvds = 'tcmb_evds';
}
