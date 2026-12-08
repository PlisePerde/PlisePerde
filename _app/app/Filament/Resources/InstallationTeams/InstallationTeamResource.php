<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationTeams;

use App\Enums\StaffRole;
use App\Filament\Pages\AppointmentCalendar;
use App\Filament\Resources\InstallationTeams\Pages\CreateInstallationTeam;
use App\Filament\Resources\InstallationTeams\Pages\EditInstallationTeam;
use App\Filament\Resources\InstallationTeams\Pages\ListInstallationTeams;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\MissingPrerequisite;
use App\Models\InstallationTeam;
use App\Models\User;
use App\Services\Localization\TurkishText;
use App\Services\Services\TeamCommitments;
use App\Services\Services\TeamLoad;
use App\Services\Services\TeamMembership;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Installation teams at /admin/installation-team/ (HZM-15): name, daily capacity and members (users with the Installer role).
 * A team is switched off, never deleted, so the appointment history keeps its team.
 */
final class InstallationTeamResource extends Resource
{
    #[\Override]
    protected static ?string $model = InstallationTeam::class;

    #[\Override]
    protected static ?string $slug = 'installation-team';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('name')->label(__('admin.appointments.team_name'))->required()->maxLength(100)->unique(ignoreRecord: true),
                TextInput::make('daily_capacity')->label(__('admin.appointments.capacity'))->required()->numeric()->integer()->minValue(1)->maxValue(50)->default(4)->live(onBlur: true),
                Select::make('coverage_district_ids')->label(__('admin.appointments.coverage'))->helperText(__('admin.appointments.coverage_hint'))->multiple()->searchable()->columnSpanFull()
                    ->getSearchResultsUsing(static fn (string $search): array => self::districtOptions(static fn (Builder $query): Builder => $query->whereLike('districts.name_folded', '%'.addcslashes(app(TurkishText::class)->fold($search), '%_\\').'%')))
                    ->getOptionLabelsUsing(static fn (array $values): array => self::districtOptions(static fn (Builder $query): Builder => $query->whereIn('districts.id', array_map(intval(...), $values))))
                    ->dehydrateStateUsing(static fn (?array $state): array => array_values(array_map(intval(...), $state ?? []))),
                MissingPrerequisite::installer()->visible(static fn (): bool => ! MissingPrerequisite::hasInstaller()),
                Select::make('members')->label(__('admin.appointments.members'))->relationship('members', 'name', static fn ($query) => $query->role(StaffRole::Installer->value))->multiple()->preload()
                    ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                        $ids = array_map(intval(...), (array) $value);

                        if ($ids !== [] && User::query()->whereIn('id', $ids)->role(StaffRole::Installer->value)->count() !== count(array_unique($ids))) {
                            $fail((string) __('admin.appointments.members_installers_only'));
                        }
                    })->live()->columnSpanFull(),
                Select::make('lead_id')->label(__('order_ops.team.lead'))->dehydrated(false)
                    ->helperText(static fn (?InstallationTeam $record): ?string => self::leadWhoWillBeDropped($record))
                    ->options(static fn (Get $get): array => User::query()->whereIn('id', array_map(intval(...), (array) $get('members')))->orderBy('name')->pluck('name', 'id')->all())
                    ->afterStateHydrated(static function (Select $component, ?InstallationTeam $record): void {
                        $component->state($record instanceof InstallationTeam ? self::leadWhoMayStay($record) : null);
                    })
                    ->in(static fn (Get $get): array => array_map(intval(...), (array) $get('members'))),
            ]),
            FormLayout::card(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('admin.appointments.active'))->default(true)->live()->columnSpanFull(),
                Callout::make(__('queue_hints.team_impact'))->warning()->columnSpanFull()
                    ->description(static fn (?InstallationTeam $record): string => (string) __('queue_hints.team_impact_body', [
                        'count' => $record instanceof InstallationTeam ? app(TeamCommitments::class)->upcoming($record->id) : 0,
                        'peak' => $record instanceof InstallationTeam ? app(TeamCommitments::class)->busiestDay($record->id) : 0,
                    ]))
                    ->visible(static fn (Get $get, ?InstallationTeam $record): bool => self::breaksBookings($get, $record)),
                Checkbox::make('confirm_impact')->label(__('queue_hints.team_impact_confirm'))->accepted()->dehydrated(false)->columnSpanFull()
                    ->visible(static fn (Get $get, ?InstallationTeam $record): bool => self::breaksBookings($get, $record))->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * "Pendik, İstanbul" labels for the districts a filter picks, at most 50 of them.
     *
     * @param  \Closure(Builder): Builder  $filter
     * @return array<int, string>
     */
    private static function districtOptions(\Closure $filter): array
    {
        $query = DB::table('districts')->join('provinces', 'provinces.id', '=', 'districts.province_id')->orderBy('provinces.name')->orderBy('districts.name')->limit(50);

        return $filter($query)->get(['districts.id', 'districts.name as district', 'provinces.name as province'])
            ->mapWithKeys(static fn (object $row): array => [(int) $row->id => $row->district.', '.$row->province])->all();
    }

    /**
     * The members select lists installers only, so a lead who is no installer any more is not among the saved members: the form starts
     * without that lead instead of refusing every save with "the selected team lead is invalid" (T2-ICS-003).
     */
    private static function leadWhoMayStay(InstallationTeam $team): ?int
    {
        $lead = app(TeamMembership::class)->leadId($team);

        return $lead !== null && User::query()->whereKey($lead)->role(StaffRole::Installer->value)->exists() ? $lead : null;
    }

    /**
     * T5-v3-002: a stored lead who is no installer any more is dropped by the next save; the form says so instead of doing it silently.
     */
    private static function leadWhoWillBeDropped(?InstallationTeam $record): ?string
    {
        $lead = $record instanceof InstallationTeam ? app(TeamMembership::class)->leadId($record) : null;

        if ($lead === null || self::leadWhoMayStay($record) !== null) {
            return null;
        }

        return (string) __('order_ops.team.lead_not_installer', ['name' => (string) User::query()->whereKey($lead)->value('name')]);
    }

    /**
     * Switching off, removing every member or lowering the capacity under an already booked day leaves coming visits without
     * the team they were promised.
     */
    private static function breaksBookings(Get $get, ?InstallationTeam $record): bool
    {
        if (! $record instanceof InstallationTeam || app(TeamCommitments::class)->upcoming($record->id) === 0) {
            return false;
        }

        $capacity = $get('daily_capacity');

        return ! (bool) $get('is_active') || (array) $get('members') === [] || (is_numeric($capacity) && (int) $capacity < app(TeamCommitments::class)->busiestDay($record->id));
    }

    public static function table(Table $table): Table
    {
        $load = app(TeamLoad::class);

        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.appointments.team_name'))->searchable(),
                TextColumn::make('daily_capacity')->label(__('admin.appointments.capacity')),
                TextColumn::make('today_load')->label(__('order_ops.team.today'))->state(static fn (InstallationTeam $record): string => $load->today($record->id).'/'.$record->daily_capacity)
                    ->color(static fn (InstallationTeam $record): ?string => $load->today($record->id) >= $record->daily_capacity ? 'warning' : null),
                TextColumn::make('week_load')->label(__('order_ops.team.week'))->state(static fn (InstallationTeam $record): int => $load->week($record->id)),
                TextColumn::make('members.name')->label(__('admin.appointments.members'))->badge()->listWithLineBreaks()->limitList(3)->expandableLimitedList(),
                TextColumn::make('lead')->label(__('order_ops.team.lead'))->placeholder('—')
                    ->state(static fn (InstallationTeam $record): ?string => ($id = app(TeamMembership::class)->leadId($record)) === null ? null : User::query()->find($id)?->name),
                IconColumn::make('is_active')->label(__('admin.appointments.active'))->boolean(),
            ])
            ->defaultSort('name')
            ->filters([TernaryFilter::make('is_active')->label(__('admin.appointments.active'))])
            ->recordActions([
                Action::make('calendar')->label(__('order_ops.team.calendar'))->icon(Heroicon::OutlinedCalendarDays)
                    ->visible(static fn (): bool => AppointmentCalendar::canAccess())
                    ->url(static fn (InstallationTeam $record): string => AppointmentCalendar::getUrl(['team' => $record->public_id])),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInstallationTeams::route('/'), 'create' => CreateInstallationTeam::route('/create'), 'edit' => EditInstallationTeam::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.appointments.team');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.appointments.teams');
    }
}
