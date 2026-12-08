<?php

declare(strict_types=1);

namespace App\Filament\Customer\Concerns;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Table;

/**
 * Shared table setup of the member's list pages: the page renders only its Filament table, and an empty list says so
 * with the next step as a Filament empty state (never a hand-written box).
 */
trait ConfiguresListTable
{
    use InteractsWithTable;

    protected string $view = 'filament.customer.table-page';

    private function withEmptyState(Table $table, string $heading, string $url, string $label): Table
    {
        return $table
            ->emptyStateHeading($heading)
            ->emptyStateDescription(null)
            ->emptyStateIcon(Heroicon::OutlinedInbox)
            ->emptyStateActions([Action::make('next')->label($label)->url($url)->button()]);
    }
}
