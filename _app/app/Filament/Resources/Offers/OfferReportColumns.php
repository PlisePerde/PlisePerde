<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers;

use App\Data\Offers\OfferFigures;
use App\Models\Offer;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Offers\OfferReport;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Illuminate\Support\Carbon;
use WeakMap;

/**
 * The report part of the offer list: the period filter, the funnel columns and the summary of all offers above the table. The
 * default period is the last `panel_limits.offers.summary_days` days.
 */
final class OfferReportColumns
{
    private const string FILTER = 'period';

    /** @var WeakMap<HasTable, array<string, array<int, OfferFigures>>>|null one read per list instance and period, not one per row */
    private static ?WeakMap $read = null;

    public static function periodFilter(): Filter
    {
        return Filter::make(self::FILTER)->schema([
            DatePicker::make('from')->label(__('campaigns.filter_from'))->default(static fn (): string => self::defaultFrom()),
            DatePicker::make('until')->label(__('campaigns.filter_until'))->default(static fn (): string => app(ShopClock::class)->today()),
        ])->query(static fn ($query) => $query);
    }

    /**
     * @return list<TextColumn>
     */
    public static function columns(): array
    {
        $count = static fn (string $name, string $label, \Closure $read): TextColumn => TextColumn::make($name)->label(__($label))
            ->state(static fn (Offer $record, HasTable $livewire): int|string => $read(self::of($record, $livewire)));

        return [
            $count('impressions', 'campaigns.offers.impressions', static fn (OfferFigures $figures): int => $figures->impressions),
            $count('add_to_carts', 'campaigns.offers.add_to_carts', static fn (OfferFigures $figures): int => $figures->addToCarts),
            $count('orders', 'campaigns.offers.orders', static fn (OfferFigures $figures): int => $figures->orders),
            $count('conversion', 'campaigns.offers.conversion', static fn (OfferFigures $figures): string => self::percent($figures)),
            $count('revenue', 'campaigns.offers.revenue', static fn (OfferFigures $figures): string => self::revenue($figures)),
        ];
    }

    public static function summary(HasTable $livewire): string
    {
        [$from, $until] = self::period($livewire);
        $total = app(OfferReport::class)->total(self::figures($livewire, $from, $until));

        return (string) __('campaigns.offers.summary', [
            'from' => self::day($from), 'until' => self::day($until), 'impressions' => $total->impressions, 'adds' => $total->addToCarts,
            'orders' => $total->orders, 'conversion' => self::percent($total), 'revenue' => self::revenue($total),
        ]);
    }

    private static function of(Offer $offer, HasTable $livewire): OfferFigures
    {
        [$from, $until] = self::period($livewire);

        return self::figures($livewire, $from, $until)[$offer->id] ?? new OfferFigures;
    }

    /**
     * @return array<int, OfferFigures>
     */
    private static function figures(HasTable $livewire, string $from, string $until): array
    {
        self::$read ??= new WeakMap;
        $periods = self::$read[$livewire] ?? [];
        $periods[$from.':'.$until] ??= app(OfferReport::class)->figures($from, $until);
        self::$read[$livewire] = $periods;

        return $periods[$from.':'.$until];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function period(HasTable $livewire): array
    {
        $state = $livewire->getTableFilterState(self::FILTER) ?? [];
        $from = is_string($state['from'] ?? null) && $state['from'] !== '' ? substr($state['from'], 0, 10) : self::defaultFrom();
        $until = is_string($state['until'] ?? null) && $state['until'] !== '' ? substr($state['until'], 0, 10) : app(ShopClock::class)->today();

        return [$from, $until];
    }

    private static function defaultFrom(): string
    {
        return CarbonImmutable::parse(app(ShopClock::class)->today())->subDays(config()->integer('panel_limits.offers.summary_days'))->toDateString();
    }

    private static function day(string $date): string
    {
        return Carbon::parse($date)->format(config()->string('regional.date_format'));
    }

    public static function percent(OfferFigures $figures): string
    {
        $basisPoints = $figures->conversionBasisPoints();

        return $basisPoints === null ? '—' : app(MoneyFormatter::class)->percent($basisPoints, app()->getLocale());
    }

    public static function revenue(OfferFigures $figures): string
    {
        $formatter = app(MoneyFormatter::class);
        $amounts = [];

        foreach ($figures->revenueMinor as $currency => $minor) {
            $amounts[] = $formatter->formatMinor($minor, $currency, app()->getLocale());
        }

        return $amounts === [] ? '—' : implode(' + ', $amounts);
    }
}
