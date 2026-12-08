<?php

declare(strict_types=1);

namespace App\Filament\Resources\DealerApplications;

use App\Exceptions\Dealers\DealerApplicationException;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\DealerApplications\Pages\ListDealerApplications;
use App\Filament\Resources\DealerApplications\Pages\ViewDealerApplication;
use App\Filament\Support\WaitingQueue;
use App\Models\DealerApplication;
use App\Models\User;
use App\Services\Customers\TaxNumberCheck;
use App\Services\Dealers\DealerApplicantHistory;
use App\Services\Dealers\DealerApplicationDesk;
use App\Services\Identity\DealerCode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Dealer applications (docs/06-panels/blueprints/admin-dealer-application.md): read the application, approve it (the applicant joins
 * the dealer group) or reject it with a note. Contact data needs `view_personal_data`; a decision is made once.
 */
final class DealerApplicationResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = DealerApplication::class;

    #[\Override]
    protected static ?string $slug = 'dealer-application';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'company_name';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('received_at')->label(__('admin.dealer_applications.received'))->dateTime()->sortable(),
                TextColumn::make('company_name')->label(__('store.form.company'))->searchable(),
                TextColumn::make('contact_name')->label(__('store.form.contact'))->searchable()->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->toggleable(),
                TextColumn::make('email')->label(__('admin.customers.email'))->searchable()->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->toggleable(),
                TextColumn::make('tax_number')->label(__('store.dealer.tax_number'))->searchable()->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->toggleable(),
                TextColumn::make('city')->label(__('store.dealer.city'))->placeholder('—')->searchable(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.dealer_applications.statuses.'.$state)),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options((array) __('admin.dealer_applications.statuses')),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return $schema->columns(1)->components([
            Section::make(__('admin.dealer_applications.title'))->columns(3)->schema([
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.dealer_applications.statuses.'.$state)),
                TextEntry::make('company_name')->label(__('store.form.company')),
                TextEntry::make('city')->label(__('store.dealer.city'))->placeholder('—'),
                TextEntry::make('contact_name')->label(__('store.form.contact'))->visible($personal),
                TextEntry::make('email')->label(__('store.checkout.email'))->visible($personal),
                TextEntry::make('phone')->label(__('store.checkout.phone'))->visible($personal),
                TextEntry::make('tax_number')->label(__('store.dealer.tax_number'))->placeholder('—')->visible($personal),
                TextEntry::make('tax_check')->label(__('order_ops.dealer.tax_check'))->placeholder('—')->visible($personal)
                    ->state(static fn (DealerApplication $record): ?string => self::taxCheck($record) === null ? null : (string) __('order_ops.dealer.tax_checks.'.self::taxCheck($record)))
                    ->color(static fn (DealerApplication $record): string => match (self::taxCheck($record)) {
                        TaxNumberCheck::INVALID => 'danger',
                        TaxNumberCheck::VALID => 'success',
                        default => 'gray',
                    }),
                TextEntry::make('info_requested_at')->label(__('admin.dealer_applications.info_requested_at'))->dateTime()->placeholder('—'),
                TextEntry::make('info_request_note')->label(__('admin.dealer_applications.question'))->placeholder('—')->columnSpan(2),
                TextEntry::make('decided_at')->label(__('admin.dealer_applications.decided'))->dateTime()->placeholder('—'),
                TextEntry::make('decided_by')->label(__('order_ops.dealer.decided_by'))->placeholder('—')
                    ->state(static fn (DealerApplication $record): ?string => self::userValue($record->getAttribute('decided_by_user_id'), 'name')),
                TextEntry::make('customer')->label(__('order_ops.dealer.customer'))->placeholder('—')->visible($personal)
                    ->state(static fn (DealerApplication $record): ?string => self::userValue($record->getAttribute('customer_user_id'), 'name'))
                    ->url(static function (DealerApplication $record): ?string {
                        $customer = $record->getAttribute('customer_user_id') === null ? null : User::query()->find((int) $record->getAttribute('customer_user_id'));

                        return $customer instanceof User && CustomerResource::canView($customer) ? CustomerResource::getUrl('view', ['record' => $customer]) : null;
                    }),
                TextEntry::make('dealer_number')->label(__('order_ops.dealer.dealer_number'))->placeholder('—')
                    ->state(static function (DealerApplication $record): ?string {
                        $number = self::userValue($record->getAttribute('customer_user_id'), 'dealer_number');

                        return $number === null ? null : app(DealerCode::class)->format((int) $number);
                    }),
                TextEntry::make('decision_note')->label(__('admin.dealer_applications.note'))->placeholder('—'),
                TextEntry::make('message')->label(__('store.dealer.message'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('internal_note')->label(__('content_followups.dealer.internal_note'))->helperText(__('content_followups.dealer.internal_help'))->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('queue_hints.dealer_history'))->visible($personal)->schema([
                TextEntry::make('existing_account')->label(__('queue_hints.dealer_existing_account'))->placeholder(__('queue_hints.dealer_no_account'))
                    ->state(static fn (DealerApplication $record): ?string => self::accountLine($record))
                    ->url(static fn (DealerApplication $record): ?string => self::accountUrl($record)),
                TextEntry::make('earlier_applications')->label(__('queue_hints.dealer_earlier'))->placeholder('—')->listWithLineBreaks()
                    ->state(static fn (DealerApplication $record): array => app(DealerApplicantHistory::class)->earlier($record)),
            ]),
        ]);
    }

    private static function taxCheck(DealerApplication $record): ?string
    {
        $number = $record->getAttribute('tax_number');

        return is_string($number) && $number !== '' ? TaxNumberCheck::of($number) : null;
    }

    private static function userValue(mixed $userId, string $column): ?string
    {
        $value = $userId === null ? null : DB::table('users')->where('id', (int) $userId)->value($column);

        return $value === null || $value === '' ? null : (string) $value;
    }

    private static function accountLine(DealerApplication $application): ?string
    {
        $history = app(DealerApplicantHistory::class);
        $account = $history->account($application);

        return $account === null ? null : $history->accountSummary($account);
    }

    private static function accountUrl(DealerApplication $application): ?string
    {
        $account = app(DealerApplicantHistory::class)->account($application);

        return $account instanceof User && CustomerResource::canView($account) ? CustomerResource::getUrl('view', ['record' => $account]) : null;
    }

    /**
     * @return array<Action>
     */
    public static function actions(): array
    {
        $open = static fn (DealerApplication $record): bool => $record->isOpen() && (bool) Auth::user()?->can('update', $record);

        return [
            Action::make('internalNote')->label(__('content_followups.dealer.write_note'))->color('gray')
                ->visible(static fn (DealerApplication $record): bool => (bool) Auth::user()?->can('update', $record))
                ->modalDescription(__('content_followups.dealer.internal_help'))
                ->fillForm(static fn (DealerApplication $record): array => ['internal_note' => $record->internal_note])
                ->schema([Textarea::make('internal_note')->label(__('content_followups.dealer.internal_note'))->rows(5)->maxLength(DealerApplicationDesk::INTERNAL_NOTE_LENGTH)])
                ->action(static fn (DealerApplication $record, array $data) => self::run($record, static fn (User $actor) => app(DealerApplicationDesk::class)->keepInternalNote($record, isset($data['internal_note']) ? (string) $data['internal_note'] : null, $actor))),
            Action::make('approve')->label(__('admin.dealer_applications.approve'))->visible($open)->requiresConfirmation()
                ->modalDescription(static fn (DealerApplication $record): string => trim(__('admin.dealer_applications.approve_hint').' '.(self::taxCheck($record) === TaxNumberCheck::INVALID ? __('admin.dealer_applications.approve_tax_warning').' ' : '').(Auth::user()?->can('view_personal_data') && self::accountLine($record) !== null ? __('queue_hints.dealer_approve_account', ['account' => self::accountLine($record)]) : '')))
                ->action(static fn (DealerApplication $record) => self::run($record, static fn (User $actor) => app(DealerApplicationDesk::class)->approve($record, $actor))),
            Action::make('requestInformation')->label(__('admin.dealer_applications.request_info'))->color('gray')->visible($open)
                ->modalDescription(__('admin.dealer_applications.request_info_hint'))
                ->schema([Textarea::make('question')->label(__('admin.dealer_applications.question'))->required()->maxLength(500)])
                ->action(static fn (DealerApplication $record, array $data) => self::run($record, static fn (User $actor) => app(DealerApplicationDesk::class)->requestInformation($record, (string) $data['question'], $actor))),
            Action::make('reject')->label(__('admin.dealer_applications.reject'))->color('danger')->visible($open)
                ->modalDescription(__('admin.dealer_applications.reject_hint'))
                ->schema([Textarea::make('note')->label(__('admin.dealer_applications.note'))->helperText(__('admin.dealer_applications.note_help'))->maxLength(500)])
                ->action(static fn (DealerApplication $record, array $data) => self::run($record, static fn (User $actor) => app(DealerApplicationDesk::class)->reject($record, isset($data['note']) ? (string) $data['note'] : null, $actor))),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDealerApplications::route('/'),
            'view' => ViewDealerApplication::route('/{record}'),
        ];
    }

    /**
     * Applications nobody has decided yet.
     */
    public static function getNavigationBadge(): ?string
    {
        $open = self::waitingQuery()->count();

        return $open > 0 ? (string) $open : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<DealerApplication>
     */
    public static function waitingQuery(): Builder
    {
        return DealerApplication::query()->where('status', 'new');
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.dealer_application');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.dealer_applications.title');
    }

    /**
     * @param  callable(User): mixed  $step
     */
    private static function run(DealerApplication $record, callable $step): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $record), 403);

        try {
            $step($actor);
        } catch (DealerApplicationException $exception) {
            Notification::make()->danger()->title($exception->userMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('admin_common.done'))->send();
    }
}
