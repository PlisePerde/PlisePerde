<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Automations\AutomationHistory;
use App\Services\Automations\AutomationRegistry;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * The latest runs of one automation card with the reason of every skipped or failed step (BA-02).
 */
final class AutomationRunsAction
{
    public static function make(): Action
    {
        return Action::make('runs')
            ->label(__('order_ops.automation.runs'))
            ->icon(Heroicon::OutlinedClock)
            ->color('gray')
            ->visible(static function (array $record): bool {
                $registry = app(AutomationRegistry::class);

                return (bool) Auth::user()?->can('ViewAny:Automation') && app(AutomationHistory::class)->keepsRuns($registry->find((string) $record['key']));
            })
            ->slideOver()
            ->modalSubmitAction(false)
            ->schema(static function (array $record): array {
                $automation = app(AutomationRegistry::class)->find((string) $record['key']);
                $rows = static fn (Get $get): array => app(AutomationHistory::class)->latest($automation, (bool) $get('only_failed'));
                $columns = ['when', 'step', 'channel', 'result', 'reason'];

                return [
                    Toggle::make('only_failed')->label(__('order_ops.automation.only_failed'))->live(),
                    TextEntry::make('none')->hiddenLabel()->state(__('order_ops.material.none'))->visible(static fn (Get $get): bool => $rows($get) === []),
                    RepeatableEntry::make('rows')->hiddenLabel()->visible(static fn (Get $get): bool => $rows($get) !== [])->state($rows)
                        ->table(array_map(static fn (string $column): TableColumn => TableColumn::make(__('order_ops.automation.columns.'.$column)), $columns))
                        ->schema(array_map(TextEntry::make(...), $columns)),
                ];
            });
    }
}
