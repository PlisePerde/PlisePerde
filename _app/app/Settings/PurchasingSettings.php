<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class PurchasingSettings extends Settings
{
    public string $po_number_format;

    public int $over_receipt_tolerance_basis_points;

    public string $suggestion_run_time;

    public int $consumption_window_days;

    public int $reorder_multiplier;

    /** Gross margin floor in basis points; a supplier price increase that leaves the recent margin below it raises a warning (ADR 0132). */
    public int $margin_alert_basis_points;

    public int $margin_alert_window_days;

    /** Flat labour cost of one produced order line in minor units of the base currency; 0 leaves labour out of the operating margin (ADR 0689). */
    public int $labor_cost_per_line_minor;

    public static function group(): string
    {
        return 'purchasing';
    }
}
