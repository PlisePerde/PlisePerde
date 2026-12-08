<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Operations\Periodic\PeriodicTasks;
use App\Services\Reports\LatestMonthlyReport;
use App\Settings\GeneralSettings;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * W14: the recurring operations work of ADR-0062, overdue first, and the verdict of the newest monthly measurement report of
 * ADR-0061 (admin-dashboard-widgets.md §6.15). It only reads; work is recorded with `ops:periodic-done`.
 */
final class PeriodicTasksWidget extends TableWidget
{
    #[\Override]
    protected static ?int $sort = 15;

    #[\Override]
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:PeriodicTasksWidget');
    }

    public function table(Table $table): Table
    {
        $zone = app(GeneralSettings::class)->timezone;

        return $table
            ->stackedOnMobile()
            ->heading(__('admin_dashboard.periodic.heading'))
            ->description(static fn (): string => self::reportLine())
            ->records(static fn (): array => self::rows())
            ->columns([
                TextColumn::make('task')->label(__('admin_dashboard.periodic.task'))->wrap(),
                TextColumn::make('last_done')->label(__('admin_dashboard.periodic.last_done'))->date(timezone: $zone)->placeholder(__('admin_dashboard.periodic.never')),
                TextColumn::make('due_at')->label(__('admin_dashboard.periodic.due'))->date(timezone: $zone)->placeholder('—'),
                TextColumn::make('state')->label(__('admin_dashboard.periodic.state'))->badge()
                    ->formatStateUsing(static fn (string $state): string => __('admin_dashboard.periodic.states.'.$state))
                    ->color(static fn (string $state): string => $state === 'overdue' ? 'danger' : 'success'),
            ])
            ->paginated(false)
            ->poll('60s.visible');
    }

    /**
     * @return array<string, array{task: string, last_done: string|null, due_at: string|null, state: string}> keyed by task, overdue first
     */
    private static function rows(): array
    {
        abort_unless(self::canView(), 403);
        $rows = [];

        foreach (collect(app(PeriodicTasks::class)->status())->sortByDesc('overdue') as $row) {
            $rows[$row['task']] = [
                'task' => __('admin_dashboard.periodic.tasks.'.$row['task']),
                'last_done' => $row['last_done']?->toIso8601String(),
                'due_at' => $row['due_at']?->toIso8601String(),
                'state' => $row['overdue'] ? 'overdue' : 'on_time',
            ];
        }

        return $rows;
    }

    private static function reportLine(): string
    {
        $report = app(LatestMonthlyReport::class)->summary();

        return match (true) {
            $report === null => __('admin_dashboard.periodic.no_report'),
            $report['missed'] === 0 => __('admin_dashboard.periodic.report_ok', ['month' => $report['month']]),
            default => trans_choice('admin_dashboard.periodic.report_missed', $report['missed'], ['month' => $report['month'], 'count' => $report['missed']]),
        };
    }
}
