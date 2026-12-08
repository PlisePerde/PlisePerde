<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Exceptions\Services\AppointmentException;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\CreateAppointmentAction;
use App\Filament\Support\MissingPrerequisite;
use App\Models\Appointment;
use App\Models\InstallationTeam;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Services\AppointmentLifecycle;
use App\Services\Services\CalendarSpans;
use App\Services\Services\ShopHours;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * The team calendar at /admin/appointment-calendar/ (docs/06-panels/blueprints/admin-appointments.md §2c, HZM-17, HZM-18): one week,
 * hour rows in the shop's time zone. A request dropped on a cell is confirmed, a booked visit dropped on another cell is
 * rescheduled; both go through AppointmentLifecycle, so the capacity, overlap and reason rules are the same as on the list screen.
 * What the browser sends (id, date, hour) is checked again here before anything is written.
 */
final class AppointmentCalendar extends Page
{
    #[\Override]
    protected static ?string $slug = 'appointment-calendar';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    /**
     * Filament ships no calendar component. The week grid and the waiting list are the only custom Blade left on the page, because
     * they carry the HTML5 drag-and-drop (drop target cells, draggable blocks) that calls `move()`; everything around them is Filament.
     */
    private const string GRID_VIEW = 'filament.pages.appointment-calendar-grid';

    /** Requests listed beside the grid; the rest is reached through the appointment list. */
    private const int WAITING_LIMIT = 30;

    /** @var array<string, string> booked status => Filament colour (blueprint §2c-A) */
    public const array STATUS_COLORS = ['confirmed' => 'primary', 'rescheduled' => 'warning', 'in_progress' => 'success'];

    /** @var list<string> the booked statuses a drop may move; a visit that is under way stays where it is */
    private const array MOVABLE_STATUSES = ['confirmed', 'rescheduled'];

    public string $weekStart = '';

    public ?int $teamId = null;

    /** "week" or "day" (HZM-17). Kept in the address, so coming back or sharing the link opens the same view (E-13). */
    #[Url(as: 'view', except: 'week')]
    public string $view_mode = 'week';

    /** The day shown in the day view (Y-m-d, shop time); the week shown is the one this day lies in. */
    #[Url(as: 'date', except: '')]
    public string $day = '';

    /** One appointment kind only; `showroom_visit` is the store's own calendar (HZM-35). */
    public ?string $kind = null;

    #[Locked]
    public ?int $pendingTeamId = null;

    /** @var array<int, int> the version of each visit as the calendar last showed it */
    #[Locked]
    public array $seenVersions = [];

    /** The drop waiting for its confirmation. */
    #[Locked]
    public ?int $moveId = null;

    #[Locked]
    public ?string $moveDate = null;

    #[Locked]
    public ?int $moveHour = null;

    /** The team of the column the visit was dropped on, in the day view with one column per team. */
    #[Locked]
    public ?int $moveTeamId = null;

    #[Locked]
    public ?int $pendingId = null;

    #[Locked]
    public ?string $pendingDate = null;

    #[Locked]
    public ?int $pendingHour = null;

    public string $override = '';

    /** @var list<string> the rules the waiting move breaks; one written reason passes all of them */
    public array $blockers = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:AppointmentCalendar');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.calendar_view.title');
    }

    public function getTitle(): string
    {
        return __('admin.calendar_view.title');
    }

    public function getSubheading(): string
    {
        $days = $this->days();

        $format = config()->string('regional.date_format');
        $first = CarbonImmutable::parse($days[0])->format($format);

        return count($days) === 1 ? $first : $first.'–'.CarbonImmutable::parse($days[count($days) - 1])->format($format);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                Select::make('teamId')->label(__('admin.appointments.team'))->options(fn (): array => $this->teams())->placeholder(__('admin.calendar_view.all_teams'))->live(),
                Select::make('view_mode')->label(__('admin_visits.view'))->options(['week' => __('admin_visits.week'), 'day' => __('admin_visits.day')])->selectablePlaceholder(false)->live(),
                Select::make('kind')->label(__('admin_visits.kind'))->options(static fn (): array => collect(config()->array('appointments.kinds'))->mapWithKeys(static fn (mixed $kind): array => [(string) $kind => (string) __('mail.appointment.kind.'.$kind)])->all())->placeholder(__('admin_visits.all_kinds'))->live(),
            ]),
            Callout::make(__('admin.calendar_view.hint'))->description(__('appointment_calendar.touch_hint'))->info(),
            Section::make(__('queue_hints.move_needs_reason'))
                ->description(fn (): string => implode(' ', array_map(static fn (string $reason): string => (string) __('admin.appointments.errors.'.$reason), $this->blockers)))
                ->visible(fn (): bool => $this->pendingId !== null)
                ->schema([
                    Textarea::make('override')->hiddenLabel()->rows(2)->maxLength(500)->placeholder(__('admin.appointments.override')),
                ])
                ->footer([
                    Action::make('moveAnyway')->label(__('admin.calendar_view.move_anyway'))->action(fn () => $this->moveAnyway()),
                    Action::make('cancelMove')->label(__('admin.calendar_view.keep'))->color('gray')->action(fn () => $this->cancelMove()),
                ]),
            View::make(self::GRID_VIEW),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAppointmentAction::make(),
            Action::make('goToDate')->label(__('order_ops.calendar.go_to'))->color('gray')
                ->schema([DatePicker::make('date')->label(__('order_ops.calendar.date'))->required()])
                ->action(fn (array $data) => $this->goTo((string) $data['date'])),
            Action::make('previousWeek')->label(fn (): string => $this->isDayView() ? __('admin_visits.previous_day') : __('admin_tables.calendar.previous'))->icon(Heroicon::OutlinedChevronLeft)->color('gray')->action(fn () => $this->previousWeek()),
            Action::make('thisWeek')->label(__('admin.calendar_view.today'))->color('gray')->action(fn () => $this->thisWeek()),
            Action::make('nextWeek')->label(fn (): string => $this->isDayView() ? __('admin_visits.next_day') : __('admin_tables.calendar.next'))->icon(Heroicon::OutlinedChevronRight)->iconPosition('after')->color('gray')->action(fn () => $this->nextWeek()),
        ];
    }

    /** The same form, opened from an empty cell with its day and day part filled in. */
    public function createAppointmentAction(): Action
    {
        return CreateAppointmentAction::make();
    }

    public function mount(): void
    {
        $today = CarbonImmutable::now($this->timezone());
        $shown = $this->dayFrom($this->day) ?? $today;
        $this->view_mode = $this->view_mode === 'day' ? 'day' : 'week';
        $this->weekStart = $this->mondayOf($shown)->toDateString();
        $this->day = $shown->toDateString();

        // The team list links here with one team chosen.
        $team = request()->query('team');

        if (is_string($team) && $team !== '') {
            $id = InstallationTeam::query()->where('public_id', $team)->value('id');
            $this->teamId = $id === null ? null : (int) $id;
        }
    }

    private function dayFrom(string $value): ?CarbonImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1 && CarbonImmutable::hasFormat($value, 'Y-m-d') ? CarbonImmutable::parse($value, $this->timezone()) : null;
    }

    public function goTo(string $date): void
    {
        $day = $this->dayFrom(substr($date, 0, 10));

        if ($day instanceof CarbonImmutable) {
            $this->day = $day->toDateString();
            $this->weekStart = $this->mondayOf($day)->toDateString();
        }
    }

    public function updatedViewMode(): void
    {
        $this->view_mode = $this->view_mode === 'day' ? 'day' : 'week';

        if ($this->isDayView() && ! in_array($this->day, $this->weekDays(), true)) {
            $this->day = $this->weekStart;
        }

        $this->cancelMove();
    }

    public function isDayView(): bool
    {
        return $this->view_mode === 'day';
    }

    /**
     * The week is picked by the page and by tests; whatever else arrives (a hand-edited value) falls back to the current week.
     */
    public function updatedWeekStart(): void
    {
        $this->weekStart = $this->safeMonday($this->weekStart)->toDateString();
    }

    private function safeMonday(string $value): CarbonImmutable
    {
        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $value, $this->timezone());
        } catch (InvalidFormatException) {
            $day = null;
        }

        return $day instanceof CarbonImmutable && $day->toDateString() === $value ? $this->mondayOf($day) : $this->mondayOf(CarbonImmutable::now($this->timezone()));
    }

    /** One step back: a week, or a day in the day view. */
    public function previousWeek(): void
    {
        $this->shift(-1);
    }

    public function nextWeek(): void
    {
        $this->shift(1);
    }

    public function thisWeek(): void
    {
        $this->mount();
    }

    private function shift(int $steps): void
    {
        if ($this->isDayView()) {
            // The shown day, not the raw property: a value sent by the browser is only trusted when it is a day of the week on screen.
            $day = CarbonImmutable::parse($this->days()[0], $this->timezone())->addDays($steps);
            $this->day = $day->toDateString();
            $this->weekStart = $this->mondayOf($day)->toDateString();

            return;
        }

        $this->weekStart = CarbonImmutable::parse($this->weekStart, $this->timezone())->addWeeks($steps)->toDateString();
    }

    /**
     * @return list<string> the shown dates (Y-m-d): the week, Monday first, or the one day of the day view
     */
    public function days(): array
    {
        return $this->isDayView() && in_array($this->day, $this->weekDays(), true) ? [$this->day] : $this->weekDays();
    }

    /**
     * @return list<string>
     */
    private function weekDays(): array
    {
        $start = CarbonImmutable::parse($this->weekStart, $this->timezone());

        return array_map(static fn (int $offset): string => $start->addDays($offset)->toDateString(), range(0, 6));
    }

    /**
     * @return list<int>
     */
    public function hours(): array
    {
        [$first, $last] = config()->array('appointments.calendar_hours');

        return range((int) $first, (int) $last);
    }

    /**
     * The configured hours plus every hour of this week that holds a visit outside them, so no visit is ever hidden. The added
     * rows are not drop targets: hours() stays the only range a drop is accepted in.
     *
     * @param  array<string, list<array<string, mixed>>>  $blocks
     * @return list<int>
     */
    public function visibleHours(array $blocks): array
    {
        $hours = $this->hours();

        foreach (array_keys($blocks) as $cell) {
            $hours[] = (int) substr($cell, (int) strpos($cell, '|') + 1);
        }

        $hours = array_values(array_unique($hours));
        sort($hours);

        return $hours;
    }

    public function today(): string
    {
        return CarbonImmutable::now($this->timezone())->toDateString();
    }

    public function dayLabel(string $date): string
    {
        return CarbonImmutable::parse($date)->format(config()->string('regional.day_month_format'));
    }

    /**
     * @return array<string, list<array{id: int, public_id: string, title: string, detail: string, status: string, team: string|null, team_id: int|null, movable: bool, url: string, conflict: bool, continued: bool, minutes: int, offset: int, lane: int, lanes: int}>> booked visits by "date|hour", one entry for every hour a visit covers
     */
    public function blocks(): array
    {
        abort_unless(self::canAccess(), 403);
        $zone = $this->timezone();
        $days = $this->days();
        $from = CarbonImmutable::parse($days[0], $zone)->startOfDay()->utc();
        $to = CarbonImmutable::parse($days[count($days) - 1], $zone)->endOfDay()->utc();
        $personal = $this->seesPersonalData();
        $mayMove = $this->mayMove();
        $blocks = [];

        $query = Appointment::query()->with('team')->whereIn('status', array_keys(self::STATUS_COLORS))->whereBetween('scheduled_start_at', [$from, $to])->orderBy('scheduled_start_at');

        if ($this->teamId !== null) {
            $query->where('installation_team_id', $this->teamId);
        }

        if ($this->kind !== null) {
            $query->where('kind', $this->kind);
        }

        $appointments = $query->get();
        $spans = app(CalendarSpans::class)->of($appointments, $zone, $this->splitsByTeam());
        $this->seenVersions = [];

        foreach ($appointments as $appointment) {
            ['start' => $start, 'end' => $end, 'hours' => $covered, 'conflict' => $conflict, 'minutes' => $minutes, 'offset' => $offset, 'lane' => $lane, 'lanes' => $lanes] = $spans[$appointment->id];
            $this->seenVersions[$appointment->id] = $appointment->version;
            $block = [
                'id' => $appointment->id, 'public_id' => $appointment->public_id, 'status' => $appointment->status, 'team' => $appointment->team?->name, 'team_id' => $appointment->installation_team_id,
                'title' => $start->format('H:i').'–'.$end->format('H:i').' · '.__('mail.appointment.kind.'.$appointment->kind),
                'detail' => $this->detail($appointment, $personal),
                'movable' => $mayMove && in_array($appointment->status, self::MOVABLE_STATUSES, true),
                'url' => AppointmentResource::getUrl('view', ['record' => $appointment->public_id]),
                'conflict' => $conflict, 'continued' => false, 'minutes' => $minutes, 'offset' => $offset, 'lane' => $lane, 'lanes' => $lanes,
            ];

            foreach ($covered as $index => $hour) {
                $blocks[$start->toDateString().'|'.$hour][] = $index === 0 ? $block : ['movable' => false, 'continued' => true] + $block;
            }
        }

        return $blocks;
    }

    /**
     * @return list<array{id: int, title: string, detail: string, movable: bool, url: string, preferred_day: ?string}> requests waiting for a time, earliest preferred day first
     */
    public function waiting(): array
    {
        abort_unless(self::canAccess(), 403);
        $personal = $this->seesPersonalData();
        $mayMove = $this->mayMove();

        return array_values(Appointment::query()->where('status', AppointmentStatus::Requested->value)->when($this->kind !== null, fn ($query) => $query->where('kind', $this->kind))->orderBy('preferred_date')->orderBy('id')->limit(self::WAITING_LIMIT)->get()
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'title' => implode(' · ', array_filter([
                    $appointment->preferred_date?->format(config()->string('regional.day_month_format')) ?? '—',
                    (string) __('mail.appointment.kind.'.$appointment->kind),
                    $appointment->preferred_slot === null ? null : (string) __('store.appointment.slots.'.$appointment->preferred_slot),
                ])),
                'detail' => $this->detail($appointment, $personal),
                'movable' => $mayMove,
                'overdue' => $appointment->preferred_date !== null && $appointment->preferred_date->toDateString() < $this->today(),
                'preferred_day' => $appointment->preferred_date?->toDateString(),
                'url' => AppointmentResource::getUrl('view', ['record' => $appointment->public_id]),
            ])->all());
    }

    public function waitingTotal(): int
    {
        abort_unless(self::canAccess(), 403);

        return Appointment::query()->where('status', AppointmentStatus::Requested->value)->when($this->kind !== null, fn ($query) => $query->where('kind', $this->kind))->count();
    }

    public function appointmentListUrl(): string
    {
        return AppointmentResource::getUrl('index');
    }

    /**
     * @return array<int, string>
     */
    public function teams(): array
    {
        return InstallationTeam::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * A drop on a cell. Nothing is written yet: the move tells the customer, so it is confirmed first (HZM-24).
     */
    public function move(int $appointmentId, string $date, int $hour, ?int $columnTeamId = null): void
    {
        $target = $this->target($appointmentId, $date, $hour, $columnTeamId);

        if ($target === null || $this->staysWhereItIs(...$target)) {
            return;
        }

        [$this->moveId, $this->moveDate, $this->moveHour, $this->moveTeamId] = [$appointmentId, $date, $hour, $columnTeamId];
        $this->mountAction('confirmMove');
    }

    public function confirmMoveAction(): Action
    {
        return Action::make('confirmMove')
            ->requiresConfirmation()
            ->modalHeading(__('queue_hints.confirm_move_heading'))
            ->modalDescription(fn (): ?string => $this->moveDescription())
            ->action(function (): void {
                if ($this->moveId !== null && $this->moveDate !== null && $this->moveHour !== null) {
                    $this->place($this->moveId, $this->moveDate, $this->moveHour, null, $this->moveTeamId);
                }

                $this->reset('moveId', 'moveDate', 'moveHour', 'moveTeamId');
            });
    }

    private function moveDescription(): ?string
    {
        $target = $this->moveId === null || $this->moveDate === null || $this->moveHour === null ? null : $this->target($this->moveId, $this->moveDate, $this->moveHour, $this->moveTeamId);

        if ($target === null) {
            return null;
        }

        [$appointment, $teamId, $start] = $target;
        $clock = app(ShopClock::class);

        $preference = $this->preferenceNote($appointment, $start->setTimezone($this->timezone())->toDateString());

        return ($preference === null ? '' : $preference.' ').__('queue_hints.confirm_move', [
            'visit' => $this->detail($appointment, $this->seesPersonalData()),
            'team' => (string) (InstallationTeam::query()->whereKey($teamId)->value('name') ?? ''),
            'from' => $appointment->scheduled_start_at === null ? '—' : $clock->panelDateTime($appointment->scheduled_start_at),
            'to' => $clock->panelDateTime($start),
        ]);
    }

    /**
     * What the customer asked for, when the drop is on another day (HZM-20).
     */
    private function preferenceNote(Appointment $appointment, string $chosenDay): ?string
    {
        if ($appointment->status !== AppointmentStatus::Requested->value || $appointment->preferred_date === null || $appointment->preferred_date->toDateString() === $chosenDay) {
            return null;
        }

        $format = config()->string('regional.date_format');

        return (string) __('queue_hints.preference_differs', [
            'preferred' => $appointment->preferred_date->format($format).($appointment->preferred_slot === null ? '' : ' ('.__('store.appointment.slots.'.$appointment->preferred_slot).')'),
            'chosen' => CarbonImmutable::parse($chosenDay)->format($format),
        ]);
    }

    /**
     * The same move without dragging, for a keyboard or a touch screen: a day on screen, an hour and a team.
     */
    public function moveVisitAction(): Action
    {
        $action = Action::make('moveVisit')
            ->label(__('queue_hints.move_visit'))
            ->modalDescription(__('queue_hints.move_visit_help'));

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasTeam(...), MissingPrerequisite::team(), [
            Select::make('date')->label(__('queue_hints.move_day'))->required()->options(fn (): array => collect($this->days())->mapWithKeys(fn (string $day): array => [$day => CarbonImmutable::parse($day)->format(config()->string('regional.date_format'))])->all()),
            Select::make('hour')->label(__('queue_hints.move_hour'))->required()->options(fn (): array => collect($this->hours())->mapWithKeys(static fn (int $hour): array => [$hour => sprintf('%02d:00', $hour)])->all()),
            Select::make('team')->label(__('admin.appointments.team'))->required()->options(fn (): array => $this->teams()),
        ])
            ->fillForm(fn (array $arguments): array => ['team' => $this->teamId ?? Appointment::query()->whereKey((int) ($arguments['appointment'] ?? 0))->value('installation_team_id')])
            ->action(function (array $data, array $arguments): void {
                $this->place((int) ($arguments['appointment'] ?? 0), (string) $data['date'], (int) $data['hour'], null, (int) $data['team']);
            });
    }

    /**
     * The grid's columns: one per day, or in the day view of all teams one per working team, so a visit can change team by
     * being dropped on another column.
     *
     * @return list<array{day: string, team_id: int|null, team: string|null}>
     */
    public function columns(): array
    {
        abort_unless(self::canAccess(), 403);
        $teams = $this->columnTeams();

        if (count($teams) > 1) {
            $day = $this->days()[0];

            return array_map(static fn (int $id, string $name): array => ['day' => $day, 'team_id' => $id, 'team' => $name], array_keys($teams), array_values($teams));
        }

        return array_map(static fn (string $day): array => ['day' => $day, 'team_id' => null, 'team' => null], $this->days());
    }

    /**
     * Whether the day view draws one column per team, so only visits of the same team share a column.
     */
    private function splitsByTeam(): bool
    {
        return count($this->columnTeams()) > 1;
    }

    /**
     * @return array<int, string>
     */
    private function columnTeams(): array
    {
        return $this->isDayView() && $this->teamId === null ? $this->teams() : [];
    }

    /**
     * The visits of one cell: all of the day and hour, or only those of the column's team (a visit without one stays in the first column).
     *
     * @param  array<string, list<array<string, mixed>>>  $blocks
     * @param  array{day: string, team_id: int|null, team: string|null}  $column
     * @return list<array<string, mixed>>
     */
    public function cellBlocks(array $blocks, array $column, int $hour, bool $first): array
    {
        $cell = $blocks[$column['day'].'|'.$hour] ?? [];

        if ($column['team_id'] === null) {
            return $cell;
        }

        return array_values(array_filter($cell, static fn (array $block): bool => $block['team_id'] === $column['team_id'] || ($first && $block['team_id'] === null)));
    }

    /**
     * The opening hours drawn on the grid: which days are closed and which hour rows fall outside the day's ranges.
     *
     * @param  list<int>  $hours
     * @return array<string, array{closed: bool, outside: array<int, true>, load: array{booked: int, capacity: int}|null}> by date
     */
    public function dayNotes(array $hours): array
    {
        abort_unless(self::canAccess(), 403);
        $shop = app(ShopHours::class);
        $team = $this->teamId === null ? null : InstallationTeam::query()->find($this->teamId);
        $notes = [];

        foreach ($this->days() as $day) {
            $ranges = $shop->rangesOn(CarbonImmutable::parse($day, $this->timezone()));
            $outside = [];

            foreach ($hours as $hour) {
                $from = sprintf('%02d:00', $hour);
                $to = sprintf('%02d:00', $hour + 1);

                if (array_filter($ranges, static fn (array $range): bool => $from < $range[1] && $to > $range[0]) === []) {
                    $outside[$hour] = true;
                }
            }

            $start = CarbonImmutable::parse($day, $this->timezone());
            $notes[$day] = [
                'closed' => $ranges === [],
                'outside' => $outside,
                'load' => $team instanceof InstallationTeam ? ['booked' => Appointment::query()->where('installation_team_id', $team->id)->whereIn('status', self::MOVABLE_STATUSES)->whereBetween('scheduled_start_at', [$start->startOfDay()->utc(), $start->endOfDay()->utc()])->count(), 'capacity' => $team->daily_capacity] : null,
            ];
        }

        return $notes;
    }

    private function staysWhereItIs(Appointment $appointment, int $teamId, CarbonImmutable $start): bool
    {
        return $appointment->status !== AppointmentStatus::Requested->value && $appointment->installation_team_id === $teamId
            && $appointment->scheduled_start_at !== null && CarbonImmutable::parse($appointment->scheduled_start_at)->equalTo($start);
    }

    /**
     * What a drop asks for, checked again every time it is read; a refusal is told here.
     *
     * @return array{Appointment, int, CarbonImmutable}|null
     */
    private function target(int $appointmentId, string $date, int $hour, ?int $chosenTeamId = null): ?array
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::canAccess() && $actor->can('Update:Appointment'), 403);

        if (! in_array($date, $this->days(), true) || ! in_array($hour, $this->hours(), true)) {
            Notification::make()->danger()->title(__('admin.calendar_view.outside'))->send();

            return null;
        }

        $appointment = Appointment::query()->whereIn('status', [AppointmentStatus::Requested->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])->find($appointmentId);

        if (! $appointment instanceof Appointment || ! $actor->can('update', $appointment)) {
            Notification::make()->danger()->title(__('admin.appointments.errors.transition_not_allowed'))->send();

            return null;
        }

        // The member moved what they saw; a visit changed since then is shown again before it can be moved (blueprint E-04).
        if (isset($this->seenVersions[$appointment->id]) && $this->seenVersions[$appointment->id] !== $appointment->version) {
            Notification::make()->danger()->title(__('admin.appointments.errors.changed_meanwhile'))->send();

            return null;
        }

        // A team chosen in the move window must be one that is working.
        $teamId = $chosenTeamId === null ? $this->teamId ?? $appointment->installation_team_id : (array_key_exists($chosenTeamId, $this->teams()) ? $chosenTeamId : null);

        if ($teamId === null) {
            Notification::make()->danger()->title(__('admin.calendar_view.pick_team'))->send();

            return null;
        }

        // A booked visit keeps its minutes when it moves; a request is booked on the full hour.
        $minute = $appointment->scheduled_start_at === null || $appointment->status === AppointmentStatus::Requested->value ? 0 : CarbonImmutable::parse($appointment->scheduled_start_at)->setTimezone($this->timezone())->minute;

        return [$appointment, $teamId, CarbonImmutable::parse($date.' '.sprintf('%02d:%02d', $hour, $minute), $this->timezone())->utc()];
    }

    /**
     * The admin writes a reason and moves the visit although the team is busy then (HZM-18).
     */
    public function moveAnyway(): void
    {
        if ($this->pendingId === null || $this->pendingDate === null || $this->pendingHour === null || trim($this->override) === '') {
            Notification::make()->danger()->title(__('admin.appointments.errors.reason_required'))->send();

            return;
        }

        $this->place($this->pendingId, $this->pendingDate, $this->pendingHour, trim($this->override), $this->pendingTeamId);
    }

    public function cancelMove(): void
    {
        $this->reset('pendingId', 'pendingDate', 'pendingHour', 'pendingTeamId', 'override', 'blockers');
    }

    private function place(int $appointmentId, string $date, int $hour, ?string $override, ?int $chosenTeamId = null): void
    {
        $target = $this->target($appointmentId, $date, $hour, $chosenTeamId);
        $actor = Auth::user();

        if ($target === null || ! $actor instanceof User) {
            return;
        }

        [$appointment, $teamId, $start] = $target;
        $to = $appointment->status === AppointmentStatus::Confirmed->value ? AppointmentStatus::Rescheduled->value : AppointmentStatus::Confirmed->value;

        try {
            app(AppointmentLifecycle::class)->transition($appointment, $to, 'admin', $actor->id, null, $teamId, $start, $override);
        } catch (AppointmentException $exception) {
            if ($override === null && in_array($exception->reason, AppointmentException::OVERRIDABLE, true)) {
                $this->blockers = app(AppointmentLifecycle::class)->overridableBlockers($appointment, $teamId, $start);
                [$this->pendingId, $this->pendingDate, $this->pendingHour, $this->pendingTeamId] = [$appointmentId, $date, $hour, $teamId];

                return;
            }

            Notification::make()->danger()->title(__('admin.appointments.errors.'.$exception->reason))->send();

            return;
        }

        $this->cancelMove();
        Notification::make()->success()->title(__('admin_common.done'))->send();
    }

    /** District for everyone; the name only with the personal data permission (ADM-13). */
    private function detail(Appointment $appointment, bool $personal): string
    {
        return implode(' · ', array_filter([(string) ($appointment->address_snapshot['district'] ?? ''), $personal ? $appointment->contact_name : '']));
    }

    private function seesPersonalData(): bool
    {
        return (bool) Auth::user()?->can('view_personal_data');
    }

    private function mayMove(): bool
    {
        return (bool) Auth::user()?->can('Update:Appointment');
    }

    private function timezone(): string
    {
        return app(GeneralSettings::class)->timezone;
    }

    private function mondayOf(CarbonImmutable $date): CarbonImmutable
    {
        return $date->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }
}
