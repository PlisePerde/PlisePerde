<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Settings\GeneralSettings;
use Illuminate\Support\Carbon;

/**
 * How long the brand has been at work: the founding year of the settings and the whole years since, for the dimension line that
 * measures them (ADR-0853, ADR-0854). Without a founding year there is nothing to measure.
 */
final readonly class BrandAge
{
    public function __construct(private GeneralSettings $general) {}

    public function since(): ?int
    {
        return $this->general->founding_year;
    }

    public function years(): ?int
    {
        return $this->general->founding_year === null ? null : max(1, Carbon::now()->year - $this->general->founding_year);
    }
}
