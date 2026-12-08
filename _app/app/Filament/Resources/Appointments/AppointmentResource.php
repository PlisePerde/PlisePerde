<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments;

use App\Enums\AppointmentOutcome;
use App\Enums\AppointmentStatus;
use App\Exceptions\Services\AppointmentException;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Appointments\Pages\ViewAppointment;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\QueueBadge;
use App\Models\Appointment;
use App\Models\AppointmentPhoto;
use App\Models\AppointmentStatusChange;
use App\Models\InstallationTeam;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Services\AppointmentInterests;
use App\Services\Services\AppointmentLifecycle;
use App\Services\Services\AppointmentMessages;
use App\Services\Services\AppointmentSettings;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Appointments at /admin/appointment/ (docs/06-panels/blueprints/admin-appointments.md): the team sees the customer's preference,
 * confirms a time and a team, reschedules, cancels or marks a no-show. Every change goes through AppointmentLifecycle (HZM-22);
 * contact data needs `view_personal_data` or, for an installer, `view_assigned_personal_data` on the visit of their own team.
 */
final class AppointmentResource extends Resource
{
    #[\Override]
    protected static ?string $model = Appointment::class;

    #[\Override]
    protected static ?string $slug = 'appointment';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function getNavigationBadge(): ?string
    {
        return QueueBadge::of(Appointment::query()->where('status', AppointmentStatus::Requested->value));
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    private static function linkedOrderLabel(?int $orderId): ?string
    {
        $order = $orderId === null ? null : Order::query()->find($orderId);

        return $order instanceof Order ? $order->order_number.' · '.__('admin.orders.statuses.'.$order->status->value) : null;
    }

    private static function linkedOrderUrl(?int $orderId): ?string
    {
        $order = $orderId === null ? null : Order::query()->find($orderId);

        return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    public static function table(Table $table): Table
    {
        $zone = static fn (): string => app(GeneralSettings::class)->timezone;

        return $table
            ->columns([
                TextColumn::make('public_id')->label(__('admin_appointment_columns.code'))->formatStateUsing(static fn (string $state): string => Str::substr($state, -8))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereLike('public_id', '%'.Str::upper($search).'%')),
                TextColumn::make('contact_name')->label(__('store.appointment.name'))
                    ->state(static fn (Appointment $record): ?string => Auth::user()?->can('viewPersonalData', $record) ? $record->contact_name : null)->placeholder('—'),
                TextColumn::make('preferred_date')->label(__('admin.appointments.preferred'))->date()->sortable(),
                TextColumn::make('preferred_slot')->label(__('store.appointment.slot'))->formatStateUsing(static fn (?string $state): string => $state === null ? '—' : (string) __('store.appointment.slots.'.$state))->toggleable(),
                TextColumn::make('kind')->label(__('store.appointment.kind'))->badge()->sortable()->formatStateUsing(static fn (string $state): string => (string) __('mail.appointment.kind.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->sortable()->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.statuses.'.$state)),
                TextColumn::make('address_snapshot.district')->label(__('store.checkout.district'))->placeholder('—')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereLike('address_snapshot->district', '%'.$search.'%')),
                TextColumn::make('scheduled_start_at')->label(__('admin.appointments.scheduled'))->dateTime(timezone: $zone())->placeholder('—')->sortable()
                    ->color(static fn (Appointment $record): ?string => AppointmentQueues::isOverdue($record) ? 'danger' : null)
                    ->description(static fn (Appointment $record): ?string => AppointmentQueues::isOverdue($record) ? (string) __('queue_hints.not_closed') : null),
                TextColumn::make('team.name')->label(__('admin.appointments.team'))->placeholder('—')->toggleable(),
                TextColumn::make('outcome')->label(__('admin.appointments.outcome'))->placeholder('—')->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.outcomes.'.$state))->toggleable(),
            ])
            ->stackedOnMobile()
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('team')->withCount('photos'))
            ->defaultSort('preferred_date')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(self::statusOptions()),
                SelectFilter::make('kind')->label(__('store.appointment.kind'))->options(self::kindOptions()),
                // Keyed by public id: the chosen value is kept in the address, where an internal id must never appear (URL-11).
                SelectFilter::make('team')->label(__('admin.appointments.team'))->options(static fn (): array => InstallationTeam::query()->orderBy('name')->pluck('name', 'public_id')->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, static fn (Builder $query, string $team): Builder => $query->whereIn('installation_team_id', InstallationTeam::query()->where('public_id', $team)->select('id')))),
                Filter::make('preferred_range')
                    ->schema([
                        DatePicker::make('from')->label(__('admin_list_filters.from'))->native(false),
                        DatePicker::make('until')->label(__('admin_list_filters.until'))->native(false),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, static fn (Builder $query, string $date): Builder => $query->whereDate('preferred_date', '>=', $date))
                        ->when($data['until'] ?? null, static fn (Builder $query, string $date): Builder => $query->whereDate('preferred_date', '<=', $date))),
            ])
            ->recordActions([ViewAction::make(), ActionGroup::make(self::actions())->label(__('admin_action_groups.appointment'))->button()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $personal = static fn (?Appointment $record): bool => $record instanceof Appointment && (bool) Auth::user()?->can('viewPersonalData', $record);

        return $schema->columns(1)->components([
            Section::make(__('admin.appointments.title'))->columns(3)->schema([
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.statuses.'.$state)),
                TextEntry::make('kind')->label(__('store.appointment.kind'))->formatStateUsing(static fn (string $state): string => (string) __('mail.appointment.kind.'.$state)),
                TextEntry::make('team.name')->label(__('admin.appointments.team'))->placeholder('—'),
                TextEntry::make('contact_name')->label(__('store.appointment.name'))->visible($personal),
                TextEntry::make('contact_phone')->label(__('store.checkout.phone'))->visible($personal)->copyable()
                    ->url(static fn (Appointment $record): string => 'tel:'.preg_replace('/[^0-9+]/', '', $record->contact_phone)),
                TextEntry::make('contact_email')->label(__('store.checkout.email'))->visible($personal)->placeholder('—')->copyable()
                    ->url(static fn (Appointment $record): ?string => $record->contact_email === null ? null : 'mailto:'.$record->contact_email),
                TextEntry::make('address')->label(__('store.appointment.address'))->visible($personal)
                    ->state(static fn (Appointment $record): string => collect($record->address_snapshot ?? [])->only(['address_line', 'district', 'province', 'directions'])->filter()->implode(', ') ?: '—')->columnSpanFull(),
                TextEntry::make('preferred_date')->label(__('admin.appointments.preferred'))->date()->placeholder('—'),
                TextEntry::make('preferred_slot')->label(__('store.appointment.slot'))->formatStateUsing(static fn (?string $state): string => $state === null ? '—' : (string) __('store.appointment.slots.'.$state)),
                TextEntry::make('scheduled_start_at')->label(__('admin.appointments.scheduled'))->dateTime(timezone: app(GeneralSettings::class)->timezone)->placeholder('—'),
                TextEntry::make('interests')->label(__('admin_visits.interests'))->placeholder('—')->badge()
                    ->state(static fn (Appointment $record): array => app(AppointmentInterests::class)->names($record->interests, app()->getLocale())),
                TextEntry::make('linked_order')->label(__('queue_hints.linked_order'))->placeholder('—')
                    ->state(static fn (Appointment $record): ?string => self::linkedOrderLabel($record->order_id))
                    ->url(static fn (Appointment $record): ?string => self::linkedOrderUrl($record->order_id)),
                TextEntry::make('outcome_order')->label(__('admin_visits.order'))->placeholder('—')
                    ->url(static fn (Appointment $record): ?string => self::linkedOrderUrl($record->outcome_order_id))
                    ->state(static fn (Appointment $record): ?string => $record->outcome_order_id === null ? null : (string) Order::query()->whereKey($record->outcome_order_id)->value('order_number')),
                TextEntry::make('note')->label(__('store.appointment.note'))->placeholder('—')->columnSpanFull(),
                // The team's words can describe the customer's home: the personal data rule applies.
                TextEntry::make('result_note')->label(__('visit_checklist.result_note'))->columnSpanFull()
                    ->visible(static fn (?Appointment $record): bool => $personal($record) && filled($record?->completion_report['note'] ?? null))
                    ->state(static fn (Appointment $record): ?string => $record->completion_report['note'] ?? null),
                TextEntry::make('result_checklist')->label(__('visit_checklist.result_checklist'))->listWithLineBreaks()->columnSpanFull()
                    ->visible(static fn (?Appointment $record): bool => $personal($record) && ($record?->completion_report['checklist'] ?? []) !== [])
                    ->state(static fn (Appointment $record): array => array_map(
                        static fn (array $item): string => $item['label'].': '.__('visit_checklist.answers.'.($item['not_applicable'] ? 'not_applicable' : ($item['checked'] ? 'done' : 'not_done'))).($item['reason'] === null ? '' : ' ('.$item['reason'].')'),
                        (array) ($record->completion_report['checklist'] ?? []),
                    )),
            ]),
            Section::make(__('order_ops.appointment.messages'))->schema([
                RepeatableEntry::make('message_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)->placeholder(__('order_ops.appointment.no_messages'))
                    ->state(static fn (Appointment $record): array => app(AppointmentMessages::class)->of($record))
                    ->schema([
                        TextEntry::make('at')->label(__('appointment_infolist.when')),
                        TextEntry::make('template')->label(__('admin.notifications.template')),
                        TextEntry::make('channel')->label(__('order_ops.appointment.channel')),
                        TextEntry::make('status')->label(__('admin_common.status'))->badge(),
                    ]),
            ]),
            Section::make(__('admin.appointments.history'))->schema([
                RepeatableEntry::make('history')->hiddenLabel()->contained(false)->columns(5)->maxItemsForProcessing(100)->schema([
                    TextEntry::make('created_at')->label(__('appointment_infolist.when'))->dateTime(),
                    TextEntry::make('to_status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.statuses.'.$state)),
                    TextEntry::make('actor_label')->label(__('appointment_infolist.actor'))
                        ->state(static fn (AppointmentStatusChange $record): string => $record->actor_type === 'admin' && is_string($name = data_get($record, 'actor.name')) ? $name : (string) __('appointment_infolist.actor_types.'.$record->actor_type)),
                    TextEntry::make('schedule_change')->label(__('appointment_infolist.schedule_change'))->placeholder('—')
                        ->state(static fn (AppointmentStatusChange $record): ?string => $record->scheduleChangeText()),
                    TextEntry::make('reason')->label(__('admin.appointments.reason'))->placeholder('—'),
                ]),
            ]),
            Section::make(__('admin.appointments.photos'))->visible(static fn (Appointment $record): bool => $record->photos()->exists())->schema([
                RepeatableEntry::make('photos')->hiddenLabel()->contained(false)->columns(3)->maxItemsForProcessing(100)->schema([
                    TextEntry::make('phase')->label(__('appointment_infolist.photo_phase'))->formatStateUsing(static fn (string $state): string => (string) __('admin.task.'.$state)),
                    TextEntry::make('size_kb')->label(__('appointment_infolist.photo_size'))->suffix(' KB'),
                    TextEntry::make('created_at')->label(__('appointment_infolist.when'))->dateTime(),
                ]),
            ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    public static function actions(): array
    {
        $canUpdate = static fn (Appointment $record): bool => (bool) Auth::user()?->can('update', $record);
        $can = static fn (string $to): \Closure => static fn (Appointment $record): bool => $canUpdate($record) && in_array($to, config()->array('appointments.transitions')[$record->status] ?? [], true);
        $scheduleForm = AppointmentScheduleForm::fields();

        return [
            Action::make('confirm')->label(__('admin.appointments.confirm'))->visible($can('confirmed'))->schema($scheduleForm)->fillForm(static fn (Appointment $record): array => self::scheduleDefaults($record))
                ->action(static fn (Appointment $record, array $data) => self::run($record, 'confirmed', $data)),
            Action::make('reschedule')->label(__('admin.appointments.reschedule'))->visible($can('rescheduled'))->schema($scheduleForm)->fillForm(static fn (Appointment $record): array => self::scheduleDefaults($record))
                ->action(static fn (Appointment $record, array $data) => self::run($record, 'rescheduled', $data)),
            Action::make('resendConfirmation')->label(__('order_ops.appointment.resend'))->color('gray')->requiresConfirmation()
                ->visible(static fn (Appointment $record): bool => $canUpdate($record) && app(AppointmentMessages::class)->mayResend($record))
                ->action(static function (Appointment $record) use ($canUpdate): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $canUpdate($record), 403);
                    $result = app(AppointmentMessages::class)->resend($record, $actor);
                    $notification = Notification::make()->title(__('order_ops.appointment.resend_result.'.$result));
                    ($result === 'sent' ? $notification->success() : $notification->warning())->send();
                }),
            Action::make('cancel')->label(__('admin.appointments.cancel'))->color('danger')->visible($can('cancelled'))->requiresConfirmation()
                ->schema([Textarea::make('reason')->label(__('admin.appointments.reason'))->required()->maxLength(500)])
                ->action(static fn (Appointment $record, array $data) => self::run($record, 'cancelled', $data)),
            Action::make('outcome')->label(__('admin.appointments.outcome'))->visible(static fn (Appointment $record): bool => $canUpdate($record) && in_array($record->status, [AppointmentStatus::Confirmed->value, AppointmentStatus::InProgress->value, AppointmentStatus::Completed->value], true))
                ->schema([
                    Select::make('outcome')->label(__('admin.appointments.outcome'))->required()->live()->options(EnumOptions::for(AppointmentOutcome::class)),
                    // "Order placed" is linked to the order it led to, for the conversion report (HZM-30).
                    Select::make('order_id')->label(__('admin_visits.order'))->searchable()
                        ->visible(static fn (Get $get): bool => self::isOrderPlaced($get('outcome')))
                        ->required(static fn (Get $get): bool => self::isOrderPlaced($get('outcome')))
                        ->getSearchResultsUsing(static fn (string $search): array => Order::query()->whereLike('order_number', '%'.addcslashes($search, '%_\\').'%')->orderByDesc('id')->limit(20)->pluck('order_number', 'id')->all())
                        ->getOptionLabelUsing(static fn (mixed $value): ?string => Order::query()->whereKey((int) $value)->value('order_number')),
                ])
                ->fillForm(static fn (Appointment $record): array => ['outcome' => $record->outcome, 'order_id' => $record->outcome_order_id])
                ->action(static fn (Appointment $record, array $data) => self::run($record, 'outcome', $data)),
            Action::make('photo')->label(__('admin.appointments.photos'))->visible(static fn (Appointment $record): bool => self::mayDownloadPhotos($record) && ($record->getAttribute('photos_count') ?? $record->photos()->count()) > 0)
                ->schema([Select::make('photo')->label(__('admin.appointments.photos'))->required()->options(static fn (Appointment $record): array => $record->photos->mapWithKeys(static fn (AppointmentPhoto $photo): array => [$photo->id => __('admin.task.'.$photo->phase).' · '.$photo->size_kb.' KB'])->all())])
                ->action(static function (Appointment $record, array $data): StreamedResponse {
                    abort_unless(self::mayDownloadPhotos($record), 403);
                    $photo = $record->photos()->whereKey((int) $data['photo'])->first();
                    abort_if($photo === null, 404);
                    app(AuditLogger::class)->record('appointments', 'photo_downloaded', 'Appointment photo downloaded', ['appointment' => $record->public_id, 'photo' => $photo->id, 'phase' => $photo->phase], $record, Auth::user());

                    return Storage::disk('local')->download((string) $photo->path, $record->public_id.'-'.$photo->phase.'-'.$photo->id.'.'.pathinfo((string) $photo->path, PATHINFO_EXTENSION), ['X-Content-Type-Options' => 'nosniff']);
                }),
            Action::make('noShow')->label(__('admin.appointments.no_show'))->color('danger')->visible($can('no_show'))->requiresConfirmation()
                ->schema([Textarea::make('reason')->label(__('admin.appointments.reason'))->required()->maxLength(500)])
                ->action(static fn (Appointment $record, array $data) => self::run($record, 'no_show', $data)),
            Action::make('rebook')->label(__('admin_visits.rebook'))->icon(Heroicon::OutlinedArrowPath)->requiresConfirmation()
                ->visible(static fn (Appointment $record): bool => $canUpdate($record) && $record->status === AppointmentStatus::NoShow->value)
                ->action(static fn (Appointment $record) => self::run($record, 'rebook', [])),
        ];
    }

    private static function isOrderPlaced(mixed $outcome): bool
    {
        return ($outcome instanceof AppointmentOutcome ? $outcome->value : $outcome) === AppointmentOutcome::OrderPlaced->value;
    }

    /**
     * @return array{team: int|null, start: mixed, minutes: int}
     */
    private static function scheduleDefaults(Appointment $record): array
    {
        $minutes = $record->scheduled_start_at !== null && $record->scheduled_end_at !== null
            ? (int) $record->scheduled_start_at->diffInMinutes($record->scheduled_end_at)
            : app(AppointmentSettings::class)->slotMinutes($record->kind);

        return ['team' => $record->installation_team_id, 'start' => $record->scheduled_start_at, 'minutes' => $minutes];
    }

    /**
     * A visit photo shows the inside of a customer's home, so it is personal data like the address (ADM-13, ROL-05).
     */
    private static function mayDownloadPhotos(Appointment $record): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('view', $record) && $user->can('viewPersonalData', $record);
    }

    public static function getPages(): array
    {
        return ['index' => ListAppointments::route('/'), 'view' => ViewAppointment::route('/{record}')];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.appointment');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.appointments.title');
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        return collect(array_keys(config()->array('appointments.transitions')))->mapWithKeys(static fn (string $status): array => [$status => (string) __('admin.appointments.statuses.'.$status)])->all();
    }

    /**
     * @return array<string, string>
     */
    private static function kindOptions(): array
    {
        return collect(config()->array('appointments.kinds'))->mapWithKeys(static fn (string $kind): array => [$kind => (string) __('mail.appointment.kind.'.$kind)])->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function run(Appointment $record, string $to, array $data): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $record), 403);

        $start = isset($data['start']) ? CarbonImmutable::parse((string) $data['start'], 'UTC') : null;
        // The picker takes the shop time zone and hands over its value in the application time zone (UTC).
        $reason = isset($data['reason']) ? (string) $data['reason'] : null;

        try {
            if ($to === 'rebook') {
                app(AppointmentLifecycle::class)->rebook($record, $actor->id);
                Notification::make()->success()->title(__('admin_common.done'))->send();

                return;
            }

            if ($to === 'outcome') {
                app(AppointmentLifecycle::class)->recordOutcome($record, (string) $data['outcome'], $actor->id, isset($data['order_id']) ? (int) $data['order_id'] : null);
                Notification::make()->success()->title(__('admin_common.done'))->send();

                return;
            }

            app(AppointmentLifecycle::class)->transition($record, $to, 'admin', $actor->id, $reason, isset($data['team']) ? (int) $data['team'] : null, $start, isset($data['override']) ? (string) $data['override'] : null, isset($data['minutes']) ? (int) $data['minutes'] : null);
        } catch (AppointmentException $exception) {
            Notification::make()->danger()->title(__('admin.appointments.errors.'.$exception->reason))->send();

            return;
        }

        Notification::make()->success()->title(__('admin_common.done'))->send();
    }
}
