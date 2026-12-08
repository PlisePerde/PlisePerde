<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Support\SearchQueryTableWidget;

/**
 * The most searched queries of the range.
 */
final class PopularSearchesTableWidget extends SearchQueryTableWidget
{
    protected function list(): string
    {
        return 'popular';
    }

    protected function heading(): string
    {
        return __('admin_reports.search.popular');
    }
}
