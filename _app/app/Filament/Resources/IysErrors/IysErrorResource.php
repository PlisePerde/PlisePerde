<?php

declare(strict_types=1);

namespace App\Filament\Resources\IysErrors;

use App\Filament\Resources\IysErrors\Pages\ListIysErrors;
use App\Filament\Support\CodeExplanation;
use App\Filament\Support\QueueBadge;
use App\Filament\Support\WaitingQueue;
use App\Models\IysSyncJob;
use App\Models\User;
use App\Services\Messaging\IysRetry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Consent reports the İYS refused for good, at /admin/iys-error/ (docs/08-legal/iys.md IYS-15b, blueprint
 * admin-notification-followups §5). Read only; the recipient is not shown.
 */
final class IysErrorResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = IysSyncJob::class;

    #[\Override]
    protected static ?string $slug = 'iys-error';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * @return Builder<IysSyncJob>
     */
    public static function getEloquentQuery(): Builder
    {
        return IysSyncJob::query()->join('consents', 'consents.id', '=', 'iys_sync_jobs.consent_id')
            ->where('status', 'failed')->select(['iys_sync_jobs.*', 'consents.channel', 'consents.action', 'consents.occurred_at as consent_occurred_at']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('completed_at')->label(__('notification_followups.iys.when'))->dateTime(),
                TextColumn::make('channel')->label(__('admin.notifications.channel'))->formatStateUsing(static fn (string $state): string => (string) __('notification_followups.iys.channels.'.$state)),
                TextColumn::make('action')->label(__('notification_followups.iys.action'))->formatStateUsing(static fn (string $state): string => (string) __('notification_followups.iys.actions.'.$state)),
                TextColumn::make('consent_occurred_at')->label(__('order_ops.iys.consent_at'))->dateTime(),
                TextColumn::make('last_error_code')->label(__('notification_followups.iys.error'))->placeholder('—')->wrap()
                    ->formatStateUsing(static fn (string $state): ?string => CodeExplanation::of('order_ops.iys.codes', $state)),
                TextColumn::make('attempts')->label(__('notification_followups.iys.attempts'))->numeric(),
            ])
            ->defaultSort(static fn (Builder $query): Builder => $query->orderByDesc('iys_sync_jobs.id'))
            ->filters([
                SelectFilter::make('channel')->label(__('admin.notifications.channel'))->options(static fn (): array => (array) __('notification_followups.iys.channels'))
                    ->query(static fn (Builder $query, array $data): Builder => self::whereConsent($query, 'channel', $data['value'] ?? null)),
                SelectFilter::make('action')->label(__('notification_followups.iys.action'))->options(static fn (): array => (array) __('notification_followups.iys.actions'))
                    ->query(static fn (Builder $query, array $data): Builder => self::whereConsent($query, 'action', $data['value'] ?? null)),
                SelectFilter::make('last_error_code')->label(__('notification_followups.iys.error'))
                    ->options(static fn (): array => IysSyncJob::query()->where('status', 'failed')->whereNotNull('last_error_code')->toBase()->distinct()->orderBy('last_error_code')->pluck('last_error_code', 'last_error_code')->map(static fn (mixed $code): string => (string) CodeExplanation::of('order_ops.iys.codes', (string) $code))->all()),
            ])
            ->recordActions([
                Action::make('retry')->label(__('order_ops.iys.retry'))->visible(static fn (): bool => self::mayRetry())
                    ->schema([self::reason()])->requiresConfirmation()
                    ->action(static fn (IysSyncJob $record, array $data) => self::retry([$record->id], (string) $data['reason'])),
            ])
            ->toolbarActions([
                BulkAction::make('retrySelected')->label(__('order_ops.iys.retry_selected'))->visible(static fn (): bool => self::mayRetry())
                    ->schema([self::reason()])->requiresConfirmation()->deselectRecordsAfterCompletion()
                    ->action(static fn (Collection $records, array $data) => self::retry(array_values(array_map(intval(...), $records->modelKeys())), (string) $data['reason'])),
            ])
            ->emptyStateHeading(__('notification_followups.iys.none'));
    }

    /**
     * Channel and action belong to the consent the job carries, so the filter asks that row.
     *
     * @param  Builder<IysSyncJob>  $query
     * @return Builder<IysSyncJob>
     */
    private static function whereConsent(Builder $query, string $column, mixed $value): Builder
    {
        if (is_string($value) && $value !== '') {
            $query->getQuery()->whereIn('iys_sync_jobs.consent_id', DB::table('consents')->select('id')->where($column, $value));
        }

        return $query;
    }

    private static function reason(): Textarea
    {
        return Textarea::make('reason')->label(__('order_ops.iys.reason'))->helperText(__('order_ops.iys.reason_help'))->required()->maxLength(500);
    }

    private static function mayRetry(): bool
    {
        return (bool) Auth::user()?->can('retry_iys_sync');
    }

    /**
     * @param  list<int>  $jobIds
     */
    private static function retry(array $jobIds, string $reason): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::mayRetry(), 403);

        $result = app(IysRetry::class)->retry($jobIds, $reason, $actor);
        $notification = Notification::make()->title(__('order_ops.iys.queued', ['count' => $result['queued']]));

        ($result['superseded'] === 0 ? $notification->success() : $notification->warning()->body(__('order_ops.iys.superseded', ['count' => $result['superseded']])))->send();
    }

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(self::waitingQuery());
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<IysSyncJob>
     */
    public static function waitingQuery(): Builder
    {
        return IysSyncJob::query()->where('status', 'failed');
    }

    public static function getPages(): array
    {
        return ['index' => ListIysErrors::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('notification_followups.iys.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('notification_followups.iys.plural');
    }
}
