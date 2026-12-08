<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class InventorySettings extends Settings
{
    public int $availability_cache_seconds;

    /** Q-60: take made-to-measure orders while material is short, adding the supply lead time. */
    public bool $allow_backorder;

    /** Lead days used when no supplier states one for a short material. */
    public int $backorder_fallback_lead_days;

    /** A count difference above this share of the booked stock needs somebody other than the counter to approve; empty is off. */
    public ?int $count_variance_threshold_basis_points = null;

    public static function group(): string
    {
        return 'inventory';
    }
}
