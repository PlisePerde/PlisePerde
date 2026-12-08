<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Widgets\Reports\Support\SearchQueryTableWidget;

/**
 * Queries that found nothing, each with a link that starts a synonym group for it (only for staff who may create one).
 */
final class EmptySearchesTableWidget extends SearchQueryTableWidget
{
    protected function list(): string
    {
        return 'empty';
    }

    protected function heading(): string
    {
        return __('admin_reports.search.empty');
    }
}
