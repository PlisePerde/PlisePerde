<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Support\WebVitalsBreakdownTableWidget;

/**
 * Core Web Vitals of real visitors per device class.
 */
final class WebVitalsDeviceTableWidget extends WebVitalsBreakdownTableWidget
{
    protected function dimension(): string
    {
        return 'by_device';
    }

    protected function heading(): string
    {
        return (string) __('admin_reports.web_vitals.by_device');
    }

    #[\Override]
    protected function label(string $name): string
    {
        return (string) __('admin_reports.web_vitals.devices.'.$name);
    }
}
