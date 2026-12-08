<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Enums\AppointmentStatus;
use App\Enums\CustomerNavigationGroup;
use App\Exceptions\Services\AppointmentException;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Customers\AppointmentAccess;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Routing\StorePages;
use App\Services\Services\AppointmentLifecycle;
use App\Services\Services\AppointmentSettings;
use App\Services\Services\ShopHours;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * The member's appointments at /randevular/ (HZM-25): follow the status, cancel or ask for another day until the cut-off.
 * Every query is scoped to the signed-in user and the lifecycle checks ownership again.
 */
final class Appointments extends Page implements HasTable
{
    use HasLocalizedSlug;
    use InteractsWithTable;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Support;

    #[\Override]
    protected static ?int $navigationSort = 10;

    #[\Override]
    protected string $view = 'filament.customer.table-page';

    /**
     * CK-005: only members with an address in the service area (or an appointment already on record) have the page and its menu entry.
     */
    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && app(AppointmentAccess::class)->allows($user);
    }

    public static function getNavigationLabel(): string
    {
        return __('customer.appointments.title');
    }

    public function getTitle(): string
    {
        return __('customer.appointments.title');
    }

    public function table(Table $table): Table
    {
        $open = static fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::Requested->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value], true);
        $closed = static fn (Appointment $record): bool => $record->scheduled_start_at !== null && now()->addHours(app(AppointmentSettings::class)->cancelCutoffHours())->greaterThan($record->scheduled_start_at);

        return $table
            ->query(fn (): Builder => Appointment::query()->where('user_id', Auth::id())->orderByDesc('id'))
            ->columns([
                TextColumn::make('kind')->label(__('store.appointment.kind'))->formatStateUsing(static fn (string $state): string => (string) __('mail.appointment.kind.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('appointment_statuses.'.$state)),
                TextColumn::make('preferred_date')->label(__('admin.appointments.preferred'))->date()->placeholder('—'),
                TextColumn::make('scheduled_start_at')->label(__('admin.appointments.scheduled'))->dateTime(timezone: app(GeneralSettings::class)->timezone)->placeholder('—'),
            ])
            ->recordActions([
                Action::make('reschedule')->label(__('customer.appointments.reschedule'))->icon(Heroicon::OutlinedCalendarDays)
                    ->visible(static fn (Appointment $record): bool => $open($record) && ! $closed($record))
                    ->schema([
                        DatePicker::make('date')->label(__('store.appointment.date'))->required()->live()->native(false)
                            ->minDate(static fn (): CarbonImmutable => self::firstDay())
                            ->maxDate(static fn (): CarbonImmutable => self::firstDay()->addDays(app(AppointmentSettings::class)->horizonDays()))
                            ->disabledDates(static fn (): array => app(ShopHours::class)->closedDates(self::firstDay(), app(AppointmentSettings::class)->horizonDays())),
                        Select::make('slot')->label(__('store.appointment.slot'))->required()->options(static fn (Get $get): array => self::dayParts($get('date'))),
                    ])
                    ->action(fn (Appointment $record, array $data) => $this->guarded(fn (int $userId) => app(AppointmentLifecycle::class)->requestReschedule($record, $userId, (string) $data['date'], (string) $data['slot']))),
                // Past the cut-off the visit can only be changed by talking to the shop (HZM-25).
                Action::make('contact')->label(__('service_visits.contact'))->icon(Heroicon::OutlinedPhone)->color('gray')
                    ->visible(static fn (Appointment $record): bool => $open($record) && $closed($record))
                    ->modalDescription(__('service_visits.cutoff_closed'))
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->extraModalFooterActions(static fn (): array => self::contactActions()),
                Action::make('cancel')->label(__('customer.appointments.cancel'))->icon(Heroicon::OutlinedXMark)->color('danger')->requiresConfirmation()
                    ->visible(static fn (Appointment $record): bool => $open($record) && ! $closed($record))
                    ->action(fn (Appointment $record) => $this->guarded(fn (int $userId) => app(AppointmentLifecycle::class)->cancelByCustomer($record, $userId))),
            ])
            ->modelLabel(__('customer_extra.appointments.singular'))->pluralModelLabel(__('customer_extra.appointments.plural'))
            ->emptyStateHeading(__('customer.appointments.empty'))
            ->emptyStateDescription(null)
            ->emptyStateActions([
                Action::make('book')->label(__('storefront_states.book_measurement'))->url(app(StorePages::class)->url('appointment.request'))->button(),
            ]);
    }

    private static function firstDay(): CarbonImmutable
    {
        return app(ShopClock::class)->now()->startOfDay()->addDays(app(AppointmentSettings::class)->leadDays());
    }

    /**
     * @return array<string, string> the day parts open on the chosen day
     */
    private static function dayParts(mixed $date): array
    {
        $parts = is_string($date) && $date !== '' ? app(ShopHours::class)->dayPartsOn(CarbonImmutable::parse($date, app(ShopClock::class)->now()->getTimezone())) : array_keys(config()->array('appointments.slot_start_hour'));

        return collect($parts)->mapWithKeys(static fn (mixed $part): array => [(string) $part => (string) __('store.appointment.slots.'.$part)])->all();
    }

    /**
     * @return list<Action>
     */
    private static function contactActions(): array
    {
        $contact = app(ContactSettings::class);
        $chat = app(WhatsAppChatLink::class);
        $actions = [];

        if ($contact->phone_e164 !== '') {
            $actions[] = Action::make('call')->label(__('service_visits.call'))->icon(Heroicon::OutlinedPhone)->url('tel:'.$contact->phone_e164);
        }

        if ($chat->canOpen($contact->whatsapp_e164)) {
            $actions[] = Action::make('whatsapp')->label(__('service_visits.whatsapp'))->color('gray')->url($chat->to($contact->whatsapp_e164), shouldOpenInNewTab: true);
        }

        return $actions;
    }

    /**
     * @param  callable(int): mixed  $step
     */
    private function guarded(callable $step): void
    {
        $userId = Auth::id();
        abort_unless($userId !== null, 403);

        try {
            $step((int) $userId);
        } catch (AppointmentException $exception) {
            Notification::make()->danger()->title(__('customer.appointments.errors.'.$exception->reason))->send();

            return;
        }

        Notification::make()->success()->title(__('customer.appointments.done'))->send();
    }

    protected static function addressKey(): string
    {
        return 'appointments';
    }
}
