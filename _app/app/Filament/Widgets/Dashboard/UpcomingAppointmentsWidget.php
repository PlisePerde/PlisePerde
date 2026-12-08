<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Pages\AppointmentCalendar;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Support\RowLookup;
use App\Filament\Widgets\Dashboard\Concerns\ShowsTableFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\Appointment;
use App\Services\Localization\ShopClock;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * W6: the confirmed visits of the coming days (admin-dashboard-widgets.md §6.7, K-10). Time, kind, status, team and district only; the
 * customer's name appears on a row only when the signed-in user may see that appointment's personal data. Phone, e-mail, street
 * address and notes are never selected into the page.
 */
final class UpcomingAppointmentsWidget extends TableWidget
{
    use ShowsTableFailure;

    private const int ROWS = 8;

    private const string REQUESTED = 'requested';

    #[\Override]
    protected static ?int $sort = 7;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:UpcomingAppointmentsWidget');
    }

    public function table(Table $table): Table
    {
        $clock = app(ShopClock::class);
        $zone = app(GeneralSettings::class)->timezone;
        // From the start of the shop's day, so a visit that has begun stays in sight until it is closed.
        $from = $clock->now()->startOfDay()->utc();
        $until = $clock->now()->addDays(config()->integer('dashboard.appointments_horizon_days'))->endOfDay()->utc();
        $mayReadNames = DashboardWidgetAccess::allows('view_personal_data') || DashboardWidgetAccess::allows('view_assigned_personal_data');
        $columns = ['appointments.id', 'public_id', 'kind', 'status', 'scheduled_start_at', 'installation_team_id', 'address_snapshot', ...($mayReadNames ? ['contact_name'] : [])];

        return $table
            ->stackedOnMobile()
            ->heading(__('admin_dashboard.appointments.heading'))
            ->query(fn (): Builder => Appointment::query()
                ->select($columns)
                ->addSelect(['team_name' => RowLookup::value('installation_teams', 'name', 'appointments', 'installation_team_id')])
                ->whereIn('status', config()->array('appointments.busy_statuses'))
                ->where('scheduled_start_at', '>=', $from)
                ->where('scheduled_start_at', '<', $until)
                ->orderBy('scheduled_start_at')
                ->orderBy('appointments.id')
                ->limit(self::ROWS))
            ->columns([
                TextColumn::make('scheduled_start_at')->label(__('admin_dashboard.appointments.when'))->dateTime(timezone: $zone),
                TextColumn::make('kind')->label(__('admin_dashboard.appointments.kind'))->badge()->state(static fn (Appointment $record): string => __('mail.appointment.kind.'.$record->kind)),
                TextColumn::make('status')->label(__('admin_dashboard.appointments.status'))->badge()->state(static fn (Appointment $record): string => __('admin.appointments.statuses.'.$record->status)),
                TextColumn::make('team_name')->label(__('admin_dashboard.appointments.team'))->placeholder('—'),
                TextColumn::make('district')->label(__('admin_dashboard.appointments.district'))->state(static fn (Appointment $record): ?string => $record->address_snapshot['district'] ?? null)->placeholder('—'),
                TextColumn::make('contact_name')->label(__('admin_dashboard.appointments.customer'))
                    ->state(static fn (Appointment $record): ?string => $mayReadNames && Auth::user()?->can('viewPersonalData', $record) ? $record->getAttribute('contact_name') : null)
                    ->placeholder('—')
                    ->visible($mayReadNames),
            ])
            ->headerActions($this->headerActions())
            ->recordUrl(static fn (Appointment $record): ?string => Auth::user()?->can('view', $record) ? AppointmentResource::getUrl('view', ['record' => $record]) : null)
            ->paginated(false)
            ->poll('60s.visible')
            ->emptyStateHeading(fn (): string => $this->emptyOrFailedHeading((string) __('admin_dashboard.appointments.empty')));
    }

    /**
     * @return list<Action>
     */
    private function headerActions(): array
    {
        // Both counters in one read (the widget has a query budget).
        $busy = config()->array('appointments.busy_statuses');
        $marks = implode(', ', array_fill(0, count($busy), '?'));
        $counts = DB::table('appointments')->selectRaw(
            'coalesce(sum(case when status = ? then 1 else 0 end), 0) as requested, coalesce(sum(case when status in ('.$marks.') and scheduled_start_at < ? then 1 else 0 end), 0) as unclosed',
            [self::REQUESTED, ...$busy, app(ShopClock::class)->now()->startOfDay()->utc()->toDateTimeString()],
        )->whereIn('status', [self::REQUESTED, ...$busy])->first();
        $requested = (int) ($counts->requested ?? 0);
        $unclosed = (int) ($counts->unclosed ?? 0);

        return [
            Action::make('unclosed')->label(__('queue_hints.unclosed_visits', ['count' => $unclosed]))->color('danger')
                ->url(AppointmentResource::getUrl('index', ['tab' => 'unclosed']))->visible($unclosed > 0 && AppointmentResource::canViewAny()),
            Action::make('requested')->label(__('admin_dashboard.appointments.requested', ['count' => $requested]))->color($requested > 0 ? 'warning' : 'gray')
                ->url(AppointmentResource::getUrl('index', ['filters' => ['status' => ['value' => self::REQUESTED]]]))->visible(AppointmentResource::canViewAny()),
            Action::make('calendar')->label(__('admin_dashboard.appointments.calendar'))->color('gray')->url(AppointmentCalendar::getUrl())->visible(AppointmentCalendar::canAccess()),
        ];
    }
}
