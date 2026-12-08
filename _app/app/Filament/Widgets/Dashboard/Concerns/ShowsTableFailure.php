<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard\Concerns;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/**
 * A list whose query fails shows the failure text in its empty state instead of breaking the dashboard; the error is reported, never shown.
 */
trait ShowsTableFailure
{
    private bool $queryFailed = false;

    /**
     * @return Collection<int|string, mixed>|Paginator<int, mixed>|CursorPaginator<int, mixed>
     */
    #[\Override]
    public function getTableRecords(): Collection|Paginator|CursorPaginator
    {
        try {
            return parent::getTableRecords();
        } catch (QueryException $exception) {
            report($exception);
            $this->queryFailed = true;

            return new Collection;
        }
    }

    /**
     * The empty-state heading: the widget's own text, or the failure text after a failed query (the heading closure runs after the records are read).
     */
    protected function emptyOrFailedHeading(string $empty): string
    {
        return $this->queryFailed ? (string) __('admin_dashboard.failure.heading') : $empty;
    }
}
