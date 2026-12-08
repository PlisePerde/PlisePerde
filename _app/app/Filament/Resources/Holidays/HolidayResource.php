<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays;

use App\Enums\HolidayKind;
use App\Filament\Resources\Holidays\Pages\CreateHoliday;
use App\Filament\Resources\Holidays\Pages\EditHoliday;
use App\Filament\Resources\Holidays\Pages\ListHolidays;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Models\Holiday;
use App\Services\Localization\ShopClock;
use App\Services\Production\HolidayImpact;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rules\Unique;

/**
 * Public holidays and closures at /admin/work-calendar/ (docs/06-panels/blueprints/admin-work-calendar.md). WorkCalendar reads
 * these rows to skip days in production planning and delivery dates (URT-23).
 */
final class HolidayResource extends Resource
{
    #[\Override]
    protected static ?string $model = Holiday::class;

    #[\Override]
    protected static ?string $slug = 'work-calendar';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            Callout::make(static fn (Get $get): string => (string) self::impact($get))->warning()->columnSpanFull()
                ->visible(static fn (Get $get): bool => self::impact($get) !== null),
            FormLayout::card(__('form_layout.cards.general'), [
                DatePicker::make('holiday_date')->label(__('admin.calendar.date'))->required()->live()
                    ->unique(ignoreRecord: true, modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where('kind', $get('kind'))),
                Select::make('kind')->label(__('admin.calendar.kind'))->required()->options(self::kindOptions()),
                TextInput::make('name')->label(__('admin.calendar.name'))->required()->maxLength(100),
            ]),
            FormLayout::switches(__('form_layout.cards.options'), [
                Toggle::make('is_half_day')->label(__('admin.calendar.half_day')),
                Toggle::make('affects_production')->label(__('admin.calendar.affects_production'))->default(true)->live()
                    ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (! $value && ! $get('affects_shipping') && ! $get('affects_installation')) {
                            $fail((string) __('admin.calendar.needs_effect'));
                        }
                    }),
                Toggle::make('affects_shipping')->label(__('admin.calendar.affects_shipping'))->default(true),
                Toggle::make('affects_installation')->label(__('admin.calendar.affects_installation'))->default(true)->live(),
            ]),
        ]);
    }

    private static function impact(Get $get): ?string
    {
        $date = $get('holiday_date');

        return is_string($date) && $date !== '' ? app(HolidayImpact::class)->warning($date, (bool) $get('affects_installation'), (bool) $get('affects_production')) : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('holiday_date')->label(__('admin.calendar.date'))->date()->sortable(),
                TextColumn::make('weekday')->label(__('holiday_list.weekday'))->state(static fn (Holiday $record): string => CarbonImmutable::parse((string) $record->getRawOriginal('holiday_date'))->translatedFormat('l')),
                TextColumn::make('name')->label(__('admin.calendar.name'))->searchable(),
                TextColumn::make('kind')->label(__('admin.calendar.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.calendar.kinds.'.$state)),
                IconColumn::make('is_half_day')->label(__('admin.calendar.half_day'))->boolean(),
                IconColumn::make('affects_production')->label(__('admin.calendar.affects_production'))->boolean(),
                IconColumn::make('affects_shipping')->label(__('admin.calendar.affects_shipping'))->boolean(),
                IconColumn::make('affects_installation')->label(__('admin.calendar.affects_installation'))->boolean(),
            ])
            ->defaultSort('holiday_date')
            ->filters([
                // Past years pile up, so the list opens on today and later.
                Filter::make('upcoming')->label(__('holiday_list.upcoming'))->toggle()->default()
                    ->query(static fn (Builder $query): Builder => $query->tap(static fn (Builder $holidays) => $holidays->getQuery()->where('holiday_date', '>=', app(ShopClock::class)->today()))),
                SelectFilter::make('kind')->label(__('admin.calendar.kind'))->options(self::kindOptions()),
                SelectFilter::make('year')->label(__('admin_list_filters.year'))->options(static fn (): array => self::yearOptions())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        static fn (Builder $query, string $year): Builder => $query->whereBetween('holiday_date', [$year.'-01-01', $year.'-12-31']),
                    )),
            ])
            ->recordActions([
                EditAction::make(),
                // A day that has passed already shaped the plan and the delivery dates: it stays on record (AN-04).
                DeleteAction::make()->visible(static fn (Holiday $record): bool => ! self::isPast($record))->modalDescription(__('order_ops.calendar_days.delete_effect')),
            ])
            ->toolbarActions([BulkActionGroup::make([
                DeleteBulkAction::make()->modalDescription(__('order_ops.calendar_days.delete_effect_bulk'))
                    ->action(static function (Collection $records): void {
                        $records->reject(static fn (Holiday $record): bool => self::isPast($record))->each(static function (Holiday $record): void {
                            abort_unless(self::canDelete($record), 403);
                            $record->delete();
                        });
                    }),
            ])]);
    }

    public static function isPast(Holiday $holiday): bool
    {
        return substr((string) $holiday->getRawOriginal('holiday_date'), 0, 10) < app(ShopClock::class)->today();
    }

    /**
     * Every year from the first to the last holiday on record.
     *
     * @return array<int, string>
     */
    private static function yearOptions(): array
    {
        $first = Holiday::query()->min('holiday_date');
        $last = Holiday::query()->max('holiday_date');

        if ($first === null || $last === null) {
            return [];
        }

        $years = range((int) substr((string) $first, 0, 4), (int) substr((string) $last, 0, 4));

        return array_combine(array_map(strval(...), $years), array_map(strval(...), $years));
    }

    /**
     * @return array<string, string>
     */
    private static function kindOptions(): array
    {
        return EnumOptions::for(HolidayKind::class);
    }

    public static function getPages(): array
    {
        return ['index' => ListHolidays::route('/'), 'create' => CreateHoliday::route('/create'), 'edit' => EditHoliday::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.calendar.holiday');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.calendar.holidays');
    }
}
