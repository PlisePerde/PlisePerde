<?php

declare(strict_types=1);

namespace App\Filament\Resources\PrivacyRequests;

use App\Enums\PrivacyAnswerChannel;
use App\Filament\Resources\PrivacyRequests\Pages\ListPrivacyRequests;
use App\Filament\Resources\PrivacyRequests\Pages\ViewPrivacyRequest;
use App\Filament\Support\WaitingQueue;
use App\Models\PrivacyRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Privacy\PrivacyAnswer;
use App\Services\Privacy\PrivacyOutcomeGuard;
use App\Services\Privacy\PrivacyRequests;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Data-subject requests at /admin/privacy-request/: staff move a request on, close it and watch the legal due date
 * (docs/06-panels/blueprints/admin-privacy-request.md, T-2.16.07, RET-12).
 */
final class PrivacyRequestResource extends Resource implements WaitingQueue
{
    public const string BADGE_CACHE_KEY = 'admin.privacy_requests.overdue_badge';

    public const string PERMISSION = 'Update:PrivacyRequest';

    #[\Override]
    protected static ?string $model = PrivacyRequest::class;

    #[\Override]
    protected static ?string $slug = 'privacy-request';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('public_id')->label(__('privacy_admin.number'))->copyable()->searchable(),
                TextColumn::make('kind')->label(__('privacy_admin.kind'))->badge()->formatStateUsing(static fn (string $state): string => __('privacy_admin.kinds.'.$state)),
                TextColumn::make('status')->label(__('privacy_admin.status'))->badge()->formatStateUsing(static fn (string $state): string => __('privacy_admin.statuses.'.$state)),
                TextColumn::make('due_date')->label(__('privacy_admin.due'))->date()->sortable()
                    ->color(static fn (PrivacyRequest $record): ?string => self::dueColor($record))
                    ->description(static fn (PrivacyRequest $record): ?string => match (true) {
                        ! $record->isOpen() => null,
                        $record->isOverdue() => (string) __('privacy_admin.overdue'),
                        default => (string) __('small_hints.days_left', ['days' => (int) Carbon::today()->diffInDays($record->due_date->copy()->startOfDay())]),
                    }),
                TextColumn::make('contact_email')->label(__('privacy_admin.contact'))
                    ->state(static fn (PrivacyRequest $record): ?string => $record->user_id !== null ? (string) __('privacy_admin.member') : $record->contact_email)
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->placeholder('—'),
                TextColumn::make('created_at')->label(__('privacy_admin.received'))->dateTime()->sortable(),
            ])
            ->defaultSort('due_date')
            ->emptyStateHeading(__('privacy_admin.empty'))
            ->emptyStateDescription(__('privacy_admin.empty_description'))
            ->filters([
                Filter::make('open')->label(__('privacy_admin.filter_open'))->default()->query(static fn (Builder $query): Builder => $query->whereIn('status', PrivacyRequest::OPEN_STATUSES)),
                Filter::make('overdue')->label(__('privacy_admin.filter_overdue'))->query(static fn (Builder $query): Builder => $query->whereIn('status', PrivacyRequest::OPEN_STATUSES)->whereDate('due_date', '<', Carbon::today())),
                SelectFilter::make('status')->label(__('privacy_admin.status'))->options(collect(PrivacyRequest::STATUSES)->mapWithKeys(static fn (string $status): array => [$status => __('privacy_admin.statuses.'.$status)])->all()),
                SelectFilter::make('kind')->label(__('privacy_admin.kind'))->options(collect(PrivacyRequests::KINDS)->mapWithKeys(static fn (string $kind): array => [$kind => __('privacy_admin.kinds.'.$kind)])->all()),
            ])
            ->recordActions([ViewAction::make(), ...self::stepActions()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PrivacyRequestInfolist::configure($schema);
    }

    /**
     * The workflow steps, shared by the list rows and the detail page so staff can read the request before closing it.
     *
     * @return list<Action>
     */
    public static function stepActions(): array
    {
        return [self::startAction(), PrivacySubjectActions::prepareExport(), PrivacySubjectActions::eraseAccount(), self::closeAction('complete', 'completed', 'success'), self::rejectUnverifiedAction(), self::closeAction('reject', 'rejected', 'danger')];
    }

    public static function getNavigationBadge(): ?string
    {
        $overdue = (int) Cache::remember(self::BADGE_CACHE_KEY, config()->integer('privacy_requests.badge_cache_seconds'), static fn (): int => self::waitingQuery()->count());

        return $overdue > 0 ? (string) $overdue : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<PrivacyRequest>
     */
    public static function waitingQuery(): Builder
    {
        return PrivacyRequest::query()->whereIn('status', PrivacyRequest::OPEN_STATUSES)->whereDate('due_date', '<', Carbon::today());
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getPages(): array
    {
        return ['index' => ListPrivacyRequests::route('/'), 'view' => ViewPrivacyRequest::route('/{record}')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.privacy_request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('privacy_admin.title');
    }

    private static function dueColor(PrivacyRequest $record): ?string
    {
        if (! $record->isOpen()) {
            return null;
        }

        if ($record->isOverdue()) {
            return 'danger';
        }

        return $record->due_date->lte(Carbon::today()->addDays(config()->integer('privacy_requests.warn_days_before_due'))) ? 'warning' : null;
    }

    private static function startAction(): Action
    {
        return Action::make('start')
            ->label(__('privacy_admin.start'))
            ->color('primary')
            ->requiresConfirmation()
            ->visible(static fn (PrivacyRequest $record): bool => $record->status === 'verifying' && (bool) Auth::user()?->can(self::PERMISSION))
            ->action(static function (PrivacyRequest $record): void {
                $actor = self::actor();
                $done = app(PrivacyRequests::class)->start($record->id, $actor->id);
                self::report($done, 'started');

                if ($done) {
                    app(AuditLogger::class)->record('privacy', 'request_started', 'Privacy request started', ['request' => $record->public_id], $record, $actor);
                }
            });
    }

    private static function closeAction(string $name, string $status, string $color): Action
    {
        return Action::make($name)
            ->label(__('privacy_admin.'.$name))
            ->color($color)
            ->visible(static fn (PrivacyRequest $record): bool => $record->isOpen() && ($status === 'rejected' || $record->status === 'in_progress') && (bool) Auth::user()?->can(self::PERMISSION))
            ->schema(static fn (PrivacyRequest $record): array => [
                ...($status === 'completed' ? [Select::make('outcome')->label(__('privacy_admin.outcome'))->options(self::outcomeOptions($record))->required()] : []),
                Textarea::make('note')->label(__('privacy_admin.note'))->helperText(__('privacy_admin.note_help'))->required()->maxLength(900),
                Select::make('channel')->label(__('privacy_admin.channel'))->options(collect(PrivacyAnswerChannel::cases())->mapWithKeys(static fn (PrivacyAnswerChannel $channel): array => [$channel->value => (string) __('privacy_admin.channels.'.$channel->value)])->all())
                    ->default(PrivacyAnswerChannel::Email->value)->required()->selectablePlaceholder(false),
                Textarea::make('response')->label(__('privacy_admin.response'))->helperText(__('privacy_admin.response_help'))->required()->maxLength(4000)->rows(6),
            ])
            ->action(static function (Action $action, PrivacyRequest $record, array $data) use ($status): void {
                $actor = self::actor();
                $answer = new PrivacyAnswer((string) $data['response'], PrivacyAnswerChannel::from((string) $data['channel']));
                $refusal = $status === 'completed' ? app(PrivacyOutcomeGuard::class)->refusal($record, (string) $data['outcome'], $answer->channel) : null;

                if ($refusal !== null) {
                    Notification::make()->warning()->title(__('privacy_admin.refusals.'.$refusal))->send();
                    $action->halt();
                }

                abort_if($status === 'completed' && $record->status !== 'in_progress', 403);
                $service = app(PrivacyRequests::class);
                $done = $status === 'completed'
                    ? $service->complete($record->id, $actor->id, (string) $data['outcome'], (string) $data['note'], $answer)
                    : $service->reject($record->id, $actor->id, (string) $data['note'], $answer);
                self::report($done, 'closed');

                if ($done) {
                    app(AuditLogger::class)->record('privacy', 'request_'.$status, 'Privacy request closed', ['request' => $record->public_id, 'result' => $status, 'answered_by' => $answer->channel->value] + ($status === 'completed' ? ['outcome' => (string) $data['outcome']] : []), $record, $actor);
                }
            });
    }

    private static function rejectUnverifiedAction(): Action
    {
        return Action::make('rejectUnverified')
            ->label(__('privacy_admin.reject_unverified'))
            ->color('warning')
            ->visible(static fn (PrivacyRequest $record): bool => in_array($record->status, ['received', 'verifying'], true) && (bool) Auth::user()?->can(self::PERMISSION))
            ->modalDescription(__('privacy_admin.reject_unverified_help'))
            ->schema([Textarea::make('note')->label(__('privacy_admin.reason'))->required()->maxLength(900)])
            ->action(static function (PrivacyRequest $record, array $data): void {
                $actor = self::actor();
                $done = app(PrivacyRequests::class)->rejectUnverified($record->id, $actor->id, (string) $data['note']);
                self::report($done, 'closed');

                if ($done) {
                    app(AuditLogger::class)->record('privacy', 'request_rejected_unverified', 'Privacy request closed', ['request' => $record->public_id, 'result' => 'rejected_unverified'], $record, $actor);
                }
            });
    }

    /**
     * @return array<string, string>
     */
    private static function outcomeOptions(PrivacyRequest $record): array
    {
        return collect(PrivacyRequests::OUTCOMES[$record->kind] ?? [])->mapWithKeys(static fn (string $outcome): array => [$outcome => (string) __('privacy_admin.outcomes.'.$outcome)])->all();
    }

    public static function actor(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can(self::PERMISSION), 403);

        return $actor;
    }

    public static function report(bool $done, string $successKey): void
    {
        Cache::forget(self::BADGE_CACHE_KEY);

        $notification = Notification::make()->title(__('privacy_admin.'.($done ? $successKey : 'not_allowed')));
        ($done ? $notification->success() : $notification->warning())->send();
    }
}
