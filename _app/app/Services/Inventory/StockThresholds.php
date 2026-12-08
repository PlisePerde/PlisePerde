<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Settings\AutomationSettings;

/**
 * The thresholds in force for a material (STK-37): its own, else the shared `automations.low_stock_threshold`; the critical
 * one falls back to `automations.low_stock_critical_percent` of the low one. The alert service, the material list's colour
 * and its low-stock filter all read this one rule.
 */
final readonly class StockThresholds
{
    public function __construct(private AutomationSettings $settings) {}

    public function low(?int $own): ?int
    {
        return $own ?? $this->settings->low_stock_threshold;
    }

    public function critical(?int $own, ?int $low): ?int
    {
        return $own ?? ($low === null ? null : intdiv($low * $this->settings->low_stock_critical_percent, 100));
    }

    public function sharedLow(): ?int
    {
        return $this->settings->low_stock_threshold;
    }
}
