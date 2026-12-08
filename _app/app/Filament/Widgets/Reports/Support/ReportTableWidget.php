<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * A table of a report page over rows the report service already calculated (`->records()`), so a widget never runs its own query.
 */
abstract class ReportTableWidget extends TableWidget
{
    use ReadsReportPeriod;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    /**
     * The heading and the empty state every report table has; the widget adds the records and columns. A table that can grow
     * long (a day per row, an order per row) passes `$paginated` and returns `paginate()` from its records.
     */
    protected function base(Table $table, string $heading, bool $paginated = false): Table
    {
        return $table->heading($heading)->paginated($paginated)->emptyStateHeading(__('admin_reports.common.empty'));
    }

    /**
     * @param  array<array-key, array<string, mixed>>  $rows
     * @return LengthAwarePaginator<array-key, array<string, mixed>>
     */
    protected function paginate(array $rows, int $page, int $recordsPerPage): LengthAwarePaginator
    {
        return new LengthAwarePaginator(array_slice($rows, ($page - 1) * $recordsPerPage, $recordsPerPage, preserve_keys: true), count($rows), $recordsPerPage, $page);
    }
}
