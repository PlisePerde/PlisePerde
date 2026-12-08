<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Reports\ReportPeriod;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Throwable;

/**
 * The shared filter fields of the report pages (a date range, a language, or both); a page returns them from `filtersForm()`.
 */
final class ReportPeriodFilters
{
    /**
     * @return list<Component>
     */
    public static function schema(bool $withLocale = false): array
    {
        $fields = [
            ToggleButtons::make('preset')->label(__('order_ops.reports.preset'))->inline()->live()->dehydrated(false)->columnSpanFull()
                ->options(['last_7' => __('order_ops.reports.presets.last_7'), 'last_30' => __('order_ops.reports.presets.last_30'), 'this_month' => __('order_ops.reports.presets.this_month'), 'last_month' => __('order_ops.reports.presets.last_month')])
                ->afterStateUpdated(static function (?string $state, Set $set): void {
                    $range = self::presetRange((string) $state);

                    if ($range !== null) {
                        $set('from', $range[0]);
                        $set('to', $range[1]);
                    }
                }),
            DatePicker::make('from')->label(__('admin_reports.filters.from'))->native(false)->displayFormat('d.m.Y')->required()->live()->maxDate(app(ShopClock::class)->now())->helperText(self::clippedNote(...)),
            DatePicker::make('to')->label(__('admin_reports.filters.to'))->native(false)->displayFormat('d.m.Y')->required()->live()->afterOrEqual('from')->maxDate(app(ShopClock::class)->now()),
        ];

        if ($withLocale) {
            $fields[] = self::locale(required: true);
        }

        return $fields;
    }

    /**
     * Tells the user when the reports start later than the day they picked because the range is longer than the reports allow.
     */
    public static function clippedNote(Get $get): ?string
    {
        try {
            $start = ReportPeriod::clippedStart(['from' => $get('from'), 'to' => $get('to')]);
        } catch (Throwable) {
            // The state comes from the browser: a tampered date is refused by validation, the note simply stays silent.
            return null;
        }

        return $start instanceof CarbonImmutable ? (string) __('admin_reports.filters.clipped', ['date' => app(ShopClock::class)->displayDate($start), 'days' => config()->integer('exports.sales_report_max_days')]) : null;
    }

    /**
     * @return array{0: string, 1: string}|null the first and last day of a ready-made range on the shop's clock
     */
    public static function presetRange(string $preset): ?array
    {
        $today = app(ShopClock::class)->now()->startOfDay();
        $previousMonth = $today->startOfMonth()->subMonthNoOverflow();

        return match ($preset) {
            'last_7' => [$today->subDays(6)->toDateString(), $today->toDateString()],
            'last_30' => [$today->subDays(29)->toDateString(), $today->toDateString()],
            'this_month' => [$today->startOfMonth()->toDateString(), $today->toDateString()],
            'last_month' => [$previousMonth->toDateString(), $previousMonth->endOfMonth()->toDateString()],
            default => null,
        };
    }

    /**
     * @return list<Component>
     */
    public static function localeSchema(): array
    {
        return [self::locale(required: false)];
    }

    /**
     * The state a report page opens with: the last days up to today on the shop's clock.
     *
     * @return array{from: string, to: string}
     */
    public static function defaultPeriod(): array
    {
        $now = app(ShopClock::class)->now();

        return ['from' => $now->subDays(config()->integer('dashboard.default_range_days') - 1)->toDateString(), 'to' => $now->toDateString()];
    }

    private static function locale(bool $required): Select
    {
        return Select::make('locale')->label(__('admin_reports.filters.locale'))->live()->required($required)->placeholder(__('admin_reports.filters.all_languages'))
            ->options(static fn (): array => app(Locales::class)->active()->pluck('name', 'code')->all());
    }
}
