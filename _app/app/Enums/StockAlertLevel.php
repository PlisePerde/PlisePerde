<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How low a material is (`stock_alerts.level`): the stock alert job opens the alert, the dashboard only counts them.
 */
enum StockAlertLevel: string
{
    case Low = 'low';
    case Critical = 'critical';
}
