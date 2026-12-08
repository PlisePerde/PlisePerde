<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use App\Services\Localization\ShopClock;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

/**
 * `contact.special_hours`: date (Y-m-d) => list of [open, close] ranges; an empty list means closed that day (settings-reference.md).
 */
final readonly class SpecialHoursField implements StructuredField
{
    public function component(string $key, string $label): Repeater
    {
        // One table row per range: a day with a lunch break is two rows with the same date, and a closed day is one row with the switch on.
        return Repeater::make($key)->label($label)->columnSpanFull()->defaultItems(0)->helperText(__('settings_form.hours.special_empty'))->addActionLabel(__('settings_form.hours.add_date'))
            ->compact()->reorderable(false)->extraAttributes(['class' => 'fi-hours-special'])
            ->table([
                TableColumn::make((string) __('settings_form.hours.date'))->width('30%'),
                TableColumn::make((string) __('settings_form.hours.closed'))->width('20%'),
                TableColumn::make((string) __('settings_form.hours.open'))->width('25%'),
                TableColumn::make((string) __('settings_form.hours.close'))->width('25%'),
            ])
            // Days that have passed pile up in the form; one click takes them off, and nothing changes until it is saved (CL-04).
            ->hintAction(Action::make('clearPast')->label(__('settings_form.hours.clear_past'))->requiresConfirmation()
                ->action(static fn (Repeater $component): Repeater => $component->state(array_filter((array) $component->getRawState(), static fn (mixed $row): bool => ! is_array($row) || ! self::isPast((string) ($row['date'] ?? ''))))))
            ->rule(HourRanges::ruleByDate())
            ->schema([
                DatePicker::make('date')->label(__('settings_form.hours.date'))->hiddenLabel()->native(false)->required(),
                Toggle::make('closed')->label(__('settings_form.hours.closed'))->hiddenLabel()->live(),
                TimePicker::make('open')->label(__('settings_form.hours.open'))->hiddenLabel()->seconds(false)->native(true)->required(static fn (Get $get): bool => ! $get('closed'))->disabled(static fn (Get $get): bool => (bool) $get('closed')),
                TimePicker::make('close')->label(__('settings_form.hours.close'))->hiddenLabel()->seconds(false)->native(true)->required(static fn (Get $get): bool => ! $get('closed'))->disabled(static fn (Get $get): bool => (bool) $get('closed'))->after('open'),
            ]);
    }

    private static function isPast(string $date): bool
    {
        return $date !== '' && substr($date, 0, 10) < app(ShopClock::class)->today();
    }

    public function toState(array $value): array
    {
        $rows = [];

        foreach ($value as $date => $ranges) {
            $ranges = array_values(array_filter((array) $ranges, is_array(...)));

            if ($ranges === []) {
                $rows[] = ['date' => (string) $date, 'closed' => true, 'open' => null, 'close' => null];

                continue;
            }

            foreach ($ranges as $range) {
                $rows[] = ['date' => (string) $date, 'closed' => false, 'open' => $range[0] ?? null, 'close' => $range[1] ?? null];
            }
        }

        return $rows;
    }

    public function fromState(array $state, array $stored): array
    {
        $hours = [];
        $closed = [];

        foreach (array_filter($state, is_array(...)) as $row) {
            $date = substr((string) ($row['date'] ?? ''), 0, 10);

            if ($date === '') {
                continue;
            }

            $hours[$date] ??= [];

            if ($row['closed'] ?? false) {
                $closed[$date] = true;

                continue;
            }

            $hours[$date][] = [substr((string) ($row['open'] ?? ''), 0, 5), substr((string) ($row['close'] ?? ''), 0, 5)];
        }

        foreach ($hours as $date => $ranges) {
            $hours[$date] = isset($closed[$date]) ? [] : $this->sorted($ranges);
        }

        ksort($hours);

        return $hours;
    }

    /**
     * @param  list<array{string, string}>  $ranges
     * @return list<array{string, string}>
     */
    private function sorted(array $ranges): array
    {
        sort($ranges);

        return $ranges;
    }
}
