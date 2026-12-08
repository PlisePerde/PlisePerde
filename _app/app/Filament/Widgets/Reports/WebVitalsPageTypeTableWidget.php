<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Support\WebVitalsBreakdownTableWidget;

/**
 * Core Web Vitals of real visitors per page type.
 */
final class WebVitalsPageTypeTableWidget extends WebVitalsBreakdownTableWidget
{
    protected function dimension(): string
    {
        return 'by_page_type';
    }

    protected function heading(): string
    {
        return (string) __('admin_reports.web_vitals.by_page_type');
    }
}
