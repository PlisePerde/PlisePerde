<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments;

use App\Filament\Support\MissingPrerequisite;
use App\Models\Appointment;
use App\Models\InstallationTeam;
use App\Services\Services\AppointmentLifecycle;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\DB;

/**
 * Planning a visit with what speaks for or against the chosen time shown before saving
 * (docs/06-panels/blueprints/admin-appointments.md, S-06).
 */
final class AppointmentScheduleForm
{
    /**
     * @return list<Callout|Select|DateTimePicker|TextInput|TextEntry|Textarea>
     */
    public static function fields(): array
    {
        return [
            MissingPrerequisite::team()->visible(static fn (): bool => ! MissingPrerequisite::hasTeam()),
            Select::make('team')->label(__('admin.appointments.team'))->required()->live()->visible(static fn (): bool => MissingPrerequisite::hasTeam())->options(static fn (Appointment $record): array => self::teamOptions($record)),
            DateTimePicker::make('start')->label(__('admin.appointments.scheduled'))->required()->live()->seconds(false)->timezone(app(GeneralSettings::class)->timezone),
            TextInput::make('minutes')->label(__('admin_visits.minutes'))->integer()->required()->live(onBlur: true)->minValue(15)->maxValue(config()->integer('appointments.max_duration_minutes'))->suffix(__('admin_visits.minute_suffix')),
            TextEntry::make('availability')->label(__('order_ops.appointment.availability'))->listWithLineBreaks()
                ->state(static fn (Appointment $record, Get $get): array => self::availability($record, $get)),
            TextEntry::make('blockers')->label(__('order_ops.appointment.blockers'))->listWithLineBreaks()->color('danger')
                ->visible(static fn (Appointment $record, Get $get): bool => self::blockers($record, $get) !== [])
                ->state(static fn (Appointment $record, Get $get): array => self::blockers($record, $get)),
            // A reason is only asked for when something really stands in the way.
            Textarea::make('override')->label(__('admin.appointments.override'))->helperText(__('admin.appointments.override_hint'))->maxLength(500)
                ->visible(static fn (Appointment $record, Get $get): bool => self::blockers($record, $get) !== []),
        ];
    }

    /**
     * The teams that go to the visit's district come first; one that lists other districts only is still offered, marked, so a
     * staff member can send it with a reason (B-008 a).
     *
     * @return array<int, string>
     */
    private static function teamOptions(Appointment $record): array
    {
        $teams = InstallationTeam::query()->where('is_active', true)->orderBy('name')->get();
        $options = [];

        foreach ([true, false] as $covering) {
            foreach ($teams->filter(static fn (InstallationTeam $team): bool => $team->covers($record->district_id) === $covering) as $team) {
                $options[$team->id] = $covering ? $team->name : $team->name.' ('.__('admin.appointments.outside_area').')';
            }
        }

        return $options;
    }

    private static function start(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && trim($value) !== '' ? CarbonImmutable::parse($value, 'UTC') : null;
    }

    /**
     * @return list<string>
     */
    private static function blockers(Appointment $record, Get $get): array
    {
        $start = self::start($get('start'));

        if (! $start instanceof CarbonImmutable || blank($get('team'))) {
            return [];
        }

        return array_map(static fn (string $reason): string => (string) __('admin.appointments.errors.'.$reason),
            app(AppointmentLifecycle::class)->previewBlockers($record, (int) $get('team'), $start, blank($get('minutes')) ? null : (int) $get('minutes')));
    }

    /**
     * The customer's wish and what the chosen team already has on the chosen day.
     *
     * @return list<string>
     */
    private static function availability(Appointment $record, Get $get): array
    {
        $zone = app(GeneralSettings::class)->timezone;
        $lines = [(string) __('order_ops.appointment.preference', [
            'date' => $record->preferred_date === null ? '—' : CarbonImmutable::parse((string) $record->preferred_date)->format(config()->string('regional.date_format')),
            'slot' => $record->preferred_slot === null ? '—' : (string) __('store.appointment.slots.'.$record->preferred_slot),
        ])];
        $start = self::start($get('start'));

        if (! $start instanceof CarbonImmutable || blank($get('team'))) {
            return $lines;
        }

        $day = $start->setTimezone($zone);
        $visits = DB::table('appointments')->where('installation_team_id', (int) $get('team'))->where('id', '<>', $record->id)->whereIn('status', config()->array('appointments.busy_statuses'))
            ->whereBetween('scheduled_start_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()])->orderBy('scheduled_start_at')->get(['scheduled_start_at', 'scheduled_end_at']);

        if ($visits->isEmpty()) {
            return [...$lines, (string) __('order_ops.appointment.team_free')];
        }

        $time = static fn (mixed $utc): string => $utc === null ? '—' : CarbonImmutable::parse((string) $utc, 'UTC')->setTimezone($zone)->format(config()->string('regional.time_format'));

        return [...$lines, (string) __('order_ops.appointment.team_day', ['visits' => $visits->map(static fn (object $visit): string => $time($visit->scheduled_start_at).'–'.$time($visit->scheduled_end_at))->implode(', ')])];
    }
}
