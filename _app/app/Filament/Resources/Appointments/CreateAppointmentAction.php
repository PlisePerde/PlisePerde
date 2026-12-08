<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments;

use App\Exceptions\Services\AppointmentException;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Services\AppointmentChoices;
use App\Services\Services\AppointmentRequests;
use App\Services\Services\AppointmentSettings;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Taking down a request that came by phone or in the shop (E-09). It goes through the same service as the site's form, so the
 * service area, the switched-off kinds, the earliest day and the opening hours apply; confirming the time and the team stays
 * the calendar's own step.
 */
final class CreateAppointmentAction
{
    /** Whoever handles appointments (the role matrix gives sales the edit right, not a separate create right) and may see people. */
    public static function allowed(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', new Appointment) && $user->can('view_personal_data');
    }

    public static function make(): Action
    {
        $needsArea = static fn (Get $get): bool => in_array($get('kind'), config()->array('appointments.area_kinds'), true);

        return Action::make('createAppointment')->label(__('order_ops.new_appointment.action'))
            ->visible(static fn (): bool => self::allowed())
            ->modalDescription(__('order_ops.new_appointment.help'))
            ->fillForm(static fn (array $arguments): array => [
                'preferred_date' => $arguments['date'] ?? null,
                'preferred_slot' => isset($arguments['hour']) ? app(AppointmentChoices::class)->slotOfHour((int) $arguments['hour']) : null,
            ])
            ->schema([
                Select::make('kind')->label(__('admin_visits.kind'))->required()->live()->options(static fn (): array => app(AppointmentChoices::class)->kinds()),
                TextInput::make('contact_name')->label(__('order_ops.new_appointment.name'))->required()->maxLength(150),
                TextInput::make('contact_phone')->label(__('order_ops.new_appointment.phone'))->required()->maxLength(32)
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (app(PhoneNormalizer::class)->toE164((string) $value) === null) {
                            $fail((string) __('customer.profile.phone_invalid'));
                        }
                    }),
                TextInput::make('contact_email')->label(__('order_ops.new_appointment.email'))->email()->maxLength(254),
                Select::make('province_id')->label(__('order_ops.new_appointment.province'))->searchable()->live()->required($needsArea)->visible($needsArea)
                    ->options(static fn (): array => app(AppointmentChoices::class)->provinces())->afterStateUpdated(static fn (Set $set): mixed => $set('district_id', null)),
                Select::make('district_id')->label(__('order_ops.new_appointment.district'))->searchable()->required($needsArea)->visible($needsArea)
                    ->options(static fn (Get $get): array => app(AppointmentChoices::class)->districts((int) $get('province_id'))),
                TextInput::make('address_line')->label(__('order_ops.new_appointment.address'))->required($needsArea)->visible($needsArea)->maxLength(300),
                DatePicker::make('preferred_date')->label(__('order_ops.new_appointment.day'))->required(),
                Select::make('preferred_slot')->label(__('order_ops.new_appointment.slot'))->required()->options(static fn (): array => app(AppointmentChoices::class)->slots()),
                Select::make('order_id')->label(__('order_ops.new_appointment.order'))->helperText(__('order_ops.new_appointment.order_help'))->searchable()
                    ->visible(static fn (Get $get): bool => $get('kind') === 'service_visit')
                    ->getSearchResultsUsing(static fn (string $search): array => DB::table('orders')->where('order_number', 'like', '%'.addcslashes(trim($search), '%_\\').'%')->orderByDesc('id')->limit(20)->pluck('order_number', 'id')->map(strval(...))->all())
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => ($number = DB::table('orders')->where('id', (int) $value)->value('order_number')) === null ? null : (string) $number),
                TextInput::make('party_size')->label(__('order_ops.new_appointment.party'))->integer()->minValue(1)->maxValue(50)
                    ->visible(static fn (Get $get): bool => in_array($get('kind'), config()->array('appointments.party_size_kinds'), true)),
                Textarea::make('note')->label(__('admin.orders.note'))->maxLength(static fn (): int => config()->integer('appointments.max_note_length')),
            ])
            ->action(static function (array $data, Action $action): void {
                abort_unless(self::allowed(), 403);
                $area = in_array($data['kind'], config()->array('appointments.area_kinds'), true);

                try {
                    $appointment = app(AppointmentRequests::class)->submit([
                        'kind' => (string) $data['kind'], 'contact_name' => trim((string) $data['contact_name']), 'contact_phone' => (string) app(PhoneNormalizer::class)->toE164((string) $data['contact_phone']),
                        'contact_email' => blank($data['contact_email'] ?? null) ? null : trim((string) $data['contact_email']),
                        'province_id' => $area ? (int) $data['province_id'] : null, 'district_id' => $area ? (int) $data['district_id'] : null,
                        'address_line' => $area ? trim((string) $data['address_line']) : null, 'preferred_date' => substr((string) $data['preferred_date'], 0, 10), 'preferred_slot' => (string) $data['preferred_slot'],
                        'party_size' => blank($data['party_size'] ?? null) ? null : (int) $data['party_size'], 'note' => blank($data['note'] ?? null) ? null : trim((string) $data['note']),
                        'locale' => app()->getLocale(), 'user_id' => null, 'order_id' => $data['kind'] === 'service_visit' && filled($data['order_id'] ?? null) ? (int) $data['order_id'] : null,
                    ], 'admin', (int) Auth::id());
                } catch (AppointmentException $exception) {
                    $lead = app(AppointmentSettings::class)->leadDays();
                    Notification::make()->danger()->title(trans_choice('store.appointment.errors.'.$exception->reason, $lead, ['lead' => $lead]))->send();
                    $action->halt();

                    return;
                }

                app(AuditLogger::class)->record('appointment', 'created_by_staff', 'Appointment taken down by staff', ['appointment' => $appointment->public_id, 'kind' => $appointment->kind], $appointment, Auth::user());
                Notification::make()->success()->title(__('order_ops.new_appointment.created'))->send();
            });
    }
}
