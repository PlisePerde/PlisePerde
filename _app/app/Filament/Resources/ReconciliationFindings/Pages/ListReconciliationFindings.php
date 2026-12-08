<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReconciliationFindings\Pages;

use App\Filament\Resources\ReconciliationFindings\ReconciliationFindingResource;
use App\Jobs\RunReconciliationChecks;
use App\Models\ReconciliationFinding;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListReconciliationFindings extends ListRecords
{
    #[\Override]
    protected static string $resource = ReconciliationFindingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runChecks')
                ->label(__('admin_ops.reconciliation.run'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->requiresConfirmation()
                ->modalDescription(__('admin_ops.reconciliation.run_confirm'))
                ->visible(static fn (): bool => self::mayRun())
                ->action(static function (): void {
                    abort_unless(self::mayRun(), 403);

                    RunReconciliationChecks::dispatch();
                    Notification::make()->title(__('admin_ops.reconciliation.run_queued'))->success()->send();
                }),
        ];
    }

    /**
     * Running the reports is the same right as taking a finding over (`Update:ReconciliationFinding`).
     */
    private static function mayRun(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('update', new ReconciliationFinding);
    }
}
