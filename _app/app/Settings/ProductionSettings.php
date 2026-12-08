<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

final class ProductionSettings extends Settings
{
    public ?string $daily_cutoff_time = null;

    public ?int $packing_days = null;

    /** Calendar days a made-to-measure order waits for the measurement visit before production starts; 0 = no wait (ADR-0402). */
    public int $measurement_wait_days;

    public bool $align_to_requested_date;

    public bool $qc_photo_required;

    /** Allowed deviation of a cut length on the workshop sheet, in mm (default is a stand-in until the workshop answers Q-10). */
    public int $cut_tolerance_mm;

    /** When on, a job whose product has no active recipe cannot be started; off (default) only warns on the start dialog and the sheet (B-002). */
    public bool $block_start_without_recipe;

    public static function group(): string
    {
        return 'production';
    }
}
