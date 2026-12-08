<?php

declare(strict_types=1);

namespace App\Filament\Resources\FailedJobs;

use App\Enums\QueueName;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\FailedJobs\Pages\ListFailedJobs;
use App\Filament\Support\ShopDayRange;
use App\Models\FailedJob;
use App\Services\Operations\FailedJobHandler;
use App\Services\Operations\FailedJobSummary;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Failed background jobs at /admin/failed-job/ (OTM-16, blueprint admin-failed-jobs): see what failed, try it again, or
 * remove it. The job's payload is never shown.
 */
final class FailedJobResource extends Resource
{
    #[\Override]
    protected static ?string $model = FailedJob::class;

    #[\Override]
    protected static ?string $slug = 'failed-job';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('failed_at')->label(__('failed_jobs.failed_at'))->dateTime()->sortable(),
                TextColumn::make('job')->label(__('failed_jobs.job'))->state(static fn (FailedJob $record): string => FailedJobSummary::title($record->payload))
                    ->description(static fn (FailedJob $record): ?string => FailedJobSummary::needsCare($record->payload) ? (string) __('order_ops.failed_jobs.care') : null)
                    // The class name sits in the stored job; the error line is searched too (DC-03). The payload is never shown.
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static fn (Builder $any) => $any->getQuery()->whereLike('payload', '%"displayName":"%'.addcslashes($search, '%_\\').'%","%')->orWhereLike('exception', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('queue')->label(__('failed_jobs.queue'))->badge(),
                TextColumn::make('error')->label(__('failed_jobs.error'))->state(static fn (FailedJob $record): string => FailedJobSummary::error($record->exception))->wrap(),
            ])
            ->defaultSort('failed_at', 'desc')
            ->filters([
                Filter::make('failed')->schema([DatePicker::make('from')->label(__('admin_queue_tables.from')), DatePicker::make('until')->label(__('admin_queue_tables.until'))])
                    ->query(static fn (Builder $query, array $data): Builder => ShopDayRange::apply($query, 'failed_at', $data['from'] ?? null, $data['until'] ?? null)),
                SelectFilter::make('queue')->label(__('failed_jobs.queue'))->options(array_combine(array_column(QueueName::cases(), 'value'), array_column(QueueName::cases(), 'value'))),
            ])
            ->headerActions([
                Action::make('health')->label(__('order_ops.failed_jobs.health'))->link()->url(static fn (): string => Dashboard::getUrl()),
            ])
            ->emptyStateHeading(__('order_ops.failed_jobs.empty'))
            ->emptyStateDescription(__('order_ops.failed_jobs.empty_help'))
            ->recordActions([self::detailsAction(), self::retryAction(), self::forgetAction()]);
    }

    private static function detailsAction(): Action
    {
        return Action::make('details')
            ->label(__('order_ops.failed_jobs.details'))
            ->color('gray')
            ->modalSubmitAction(false)
            ->visible(static fn (FailedJob $record): bool => self::canViewAny())
            ->schema(static fn (FailedJob $record): array => [
                TextEntry::make('title')->label(__('failed_jobs.job'))->state(FailedJobSummary::title($record->payload)),
                TextEntry::make('effect')->label(__('order_ops.failed_jobs.effect'))->state(FailedJobSummary::effect($record->payload)),
                TextEntry::make('class')->label(__('order_ops.failed_jobs.class'))->state(FailedJobSummary::jobName($record->payload)),
                TextEntry::make('queue_name')->label(__('failed_jobs.queue'))->state((string) $record->queue),
                TextEntry::make('error_line')->label(__('failed_jobs.error'))->state(FailedJobSummary::error($record->exception)),
            ]);
    }

    private static function retryAction(): Action
    {
        return Action::make('retry')
            ->label(__('failed_jobs.retry'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalDescription(static fn (FailedJob $record): string => FailedJobSummary::effect($record->payload))
            ->visible(static fn (FailedJob $record): bool => Gate::allows('update', $record))
            ->action(static function (FailedJob $record): void {
                Gate::authorize('update', $record);
                self::report(app(FailedJobHandler::class)->retry($record->uuid), 'failed_jobs.retried');
            });
    }

    private static function forgetAction(): Action
    {
        return Action::make('forget')
            ->label(__('failed_jobs.forget'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->visible(static fn (FailedJob $record): bool => Gate::allows('delete', $record))
            ->action(static function (FailedJob $record): void {
                Gate::authorize('delete', $record);
                self::report(app(FailedJobHandler::class)->forget($record->uuid), 'failed_jobs.forgotten');
            });
    }

    /**
     * Success is only said when the record was still there and the command took it off the list (DC-01).
     */
    private static function report(string $outcome, string $message): void
    {
        match ($outcome) {
            FailedJobHandler::HANDLED => Notification::make()->success()->title(__($message))->send(),
            FailedJobHandler::GONE => Notification::make()->warning()->title(__('order_ops.failed_jobs.gone'))->send(),
            default => Notification::make()->danger()->title(__('order_ops.failed_jobs.not_handled'))->send(),
        };
    }

    public static function getPages(): array
    {
        return ['index' => ListFailedJobs::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('failed_jobs.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('failed_jobs.plural');
    }
}
