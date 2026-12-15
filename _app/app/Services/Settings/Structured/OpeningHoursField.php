<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/**
 * `contact.opening_hours`: day code => list of [open, close] ranges (an empty list means closed that day).
 */
final readonly class OpeningHoursField implements StructuredField
{
    public const array DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    private const int TIME_LENGTH = 5;

    private const int WEEKDAY_COUNT = 5;

    private const int GRID_COLUMNS = 12;

    private const int DAY_SPAN = 2;

    private const int STATUS_SPAN = 2;

    private const int TIME_SPAN = 3;

    private const string TIME_COLUMN_WIDTH = '37.5%';

    private const string DEFAULT_OPEN = '09:00';

    private const string DEFAULT_CLOSE = '18:00';

    public function component(string $key, string $label): Group
    {
        return Group::make()->columns(1)->columnSpanFull()->gap(false)->extraAttributes(['class' => 'fi-hours'])
            ->schema([
                $this->shortcuts($key),
                $this->header(),
                ...array_map(fn (string $day): Group => $this->dayRow($key, $day), self::DAYS),
            ]);
    }

    /**
     * Fills the week from one day so seven days need not be typed one by one; nothing is saved until the form is.
     */
    private function shortcuts(string $key): Actions
    {
        $weekdays = array_slice(self::DAYS, 1, self::WEEKDAY_COUNT - 1);
        $weekend = array_slice(self::DAYS, self::WEEKDAY_COUNT);
        $monday = self::DAYS[0];

        $copy = (static fn (array $days): Closure => static function (Get $get, Set $set) use ($key, $days, $monday): void {
            foreach ($days as $day) {
                $set($key.'.'.$day, $get($key.'.'.$monday) ?? self::closedDay());
            }
        });

        return Actions::make([
            Action::make($key.'.weekdays')->label(__('settings_form.hours.apply_weekdays'))->link()->size(Size::Small)->action($copy($weekdays)),
            Action::make($key.'.all')->label(__('settings_form.hours.apply_all'))->link()->size(Size::Small)->action($copy(array_slice(self::DAYS, 1))),
            Action::make($key.'.close_weekend')->label(__('settings_form.hours.close_weekend'))->link()->size(Size::Small)
                ->action(static function (Set $set) use ($key, $weekend): void {
                    foreach ($weekend as $day) {
                        $set($key.'.'.$day, self::closedDay());
                    }
                }),
        ])->columnSpanFull();
    }

    /**
     * The column titles appear once above the week; each row's own fields keep a screen-reader label.
     */
    private function header(): Group
    {
        $title = static fn (string $text, int $span): Text => Text::make($text)->weight(FontWeight::Medium)->columnSpan(['md' => $span]);

        return Group::make()->columns(['default' => 1, 'md' => self::GRID_COLUMNS])->extraAttributes(['class' => 'fi-hours-header'])
            ->schema([
                $title((string) __('settings_form.hours.day'), self::DAY_SPAN),
                $title((string) __('settings_form.hours.status'), self::STATUS_SPAN),
                $title((string) __('settings_form.hours.open'), self::TIME_SPAN),
                $title((string) __('settings_form.hours.close'), self::TIME_SPAN),
                $title((string) __('settings_form.hours.extra_range'), self::GRID_COLUMNS - self::DAY_SPAN - self::STATUS_SPAN - 2 * self::TIME_SPAN),
            ]);
    }

    private function dayRow(string $key, string $day): Group
    {
        $path = $key.'.'.$day;
        $isOpen = static fn (Get $get): bool => (bool) $get($path.'.enabled');

        return Group::make()->columns(['default' => 1, 'md' => self::GRID_COLUMNS])->extraAttributes(['class' => 'fi-hours-day'])
            ->schema([
                Text::make((string) __('settings_form.days.'.$day))->weight(FontWeight::Medium)->columnSpan(['md' => self::DAY_SPAN]),
                Group::make([
                    Toggle::make($path.'.enabled')->label(__('settings_form.hours.status').' · '.__('settings_form.days.'.$day))->hiddenLabel()->live()
                        ->afterStateUpdated(static function (Get $get, Set $set, bool $state) use ($path): void {
                            // Opening a closed day gives it the usual range to edit, so the day never ends up open with nothing in it.
                            if ($state && array_filter((array) $get($path.'.ranges')) === []) {
                                $set($path.'.ranges', [['open' => self::DEFAULT_OPEN, 'close' => self::DEFAULT_CLOSE]]);
                            }
                        }),
                    Text::make(static fn (Get $get): string => (string) __($isOpen($get) ? 'settings_form.hours.open_day' : 'settings_form.hours.closed_day'))->color('gray')->size(TextSize::Small),
                ])->columnSpan(['md' => self::STATUS_SPAN]),
                Repeater::make($path.'.ranges')->label(__('settings_form.hours.open').' · '.__('settings_form.hours.close').' · '.__('settings_form.days.'.$day))->hiddenLabel()->live()
                    ->columnSpan(['md' => self::GRID_COLUMNS - self::DAY_SPAN - self::STATUS_SPAN])
                    ->hidden(static fn (Get $get): bool => ! $isOpen($get))
                    ->table([
                        TableColumn::make((string) __('settings_form.hours.open'))->hiddenHeaderLabel()->width(self::TIME_COLUMN_WIDTH),
                        TableColumn::make((string) __('settings_form.hours.close'))->hiddenHeaderLabel()->width(self::TIME_COLUMN_WIDTH),
                    ])
                    ->compact()->reorderable(false)->defaultItems(0)
                    ->addAction(static fn (Action $action): Action => $action->icon(Heroicon::OutlinedPlus)->iconButton()->label(__('settings_form.hours.add_range'))->tooltip((string) __('settings_form.hours.add_range')))
                    ->rule(HourRanges::rule())
                    ->schema([
                        TimePicker::make('open')->label(__('settings_form.hours.open'))->hiddenLabel()->seconds(false)->native(true)->required(),
                        TimePicker::make('close')->label(__('settings_form.hours.close'))->hiddenLabel()->seconds(false)->native(true)->required()->after('open'),
                    ]),
            ]);
    }

    /**
     * @return array{enabled: false, ranges: list<never>}
     */
    private static function closedDay(): array
    {
        return ['enabled' => false, 'ranges' => []];
    }

    public function toState(array $value): array
    {
        $state = [];

        foreach (self::DAYS as $day) {
            $ranges = array_map(static fn (array $range): array => ['open' => $range[0] ?? null, 'close' => $range[1] ?? null], array_values(array_filter((array) ($value[$day] ?? []), is_array(...))));
            $state[$day] = ['enabled' => $ranges !== [], 'ranges' => $ranges];
        }

        return $state;
    }

    /**
     * A day is open exactly when its switch is on and it holds a range, so the stored shape (empty list = closed) never changes.
     * A day posted as a plain list of ranges (the shape before the switch existed) is read as open when it has ranges.
     */
    public function fromState(array $state, array $stored): array
    {
        $hours = [];

        foreach (self::DAYS as $day) {
            $entry = (array) ($state[$day] ?? []);
            $open = array_is_list($entry) ? $entry !== [] : (bool) ($entry['enabled'] ?? false);
            $ranges = array_is_list($entry) ? $entry : (array) ($entry['ranges'] ?? []);

            $hours[$day] = $open ? array_values(array_map(
                static fn (array $range): array => [self::time($range['open'] ?? ''), self::time($range['close'] ?? '')],
                array_filter($ranges, is_array(...)),
            )) : [];
        }

        return $hours;
    }

    private static function time(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^\d{2}:\d{2}/', $text) === 1 ? substr($text, 0, self::TIME_LENGTH) : $text;
    }
}
