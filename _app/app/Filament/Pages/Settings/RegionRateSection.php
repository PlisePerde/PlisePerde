<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\FxRates\FxRateResource;
use App\Models\FxRate;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CurrentFxRates;
use App\Services\Regions\FxConverter;
use App\Services\Regions\FxRateFigure;
use Closure;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use InvalidArgumentException;

/**
 * The rate in use per currency, when it was read and what a round base amount costs with the margin typed on the form.
 */
final class RegionRateSection
{
    private const int EXAMPLE_UNITS = 1000;

    /**
     * @param  Closure(): int  $margin  basis points as typed, saved or not
     */
    public static function make(Closure $margin): Section
    {
        return Section::make(__('order_ops.fx.section'))
            ->headerActions([Action::make('openRates')->label(__('order_ops.fx.open_rates'))->link()->visible(static fn (): bool => FxRateResource::canViewAny())->url(static fn (): string => FxRateResource::getUrl('index'))])
            ->schema([TextEntry::make('current_rates')->label(__('order_ops.fx.section'))->hiddenLabel()->listWithLineBreaks()->placeholder(__('order_ops.fx.no_foreign'))->state(static fn (): array => self::lines($margin()))]);
    }

    /**
     * @return list<string>
     */
    private static function lines(int $margin): array
    {
        $rows = app(CurrentFxRates::class)->all();

        if ($rows === []) {
            return [];
        }

        $base = app(BaseCurrency::class);
        $amount = self::EXAMPLE_UNITS * (10 ** $base->exponent());

        return array_map(static function (array $row) use ($margin, $base, $amount): string {
            $rate = $row['rate'];

            if (! $rate instanceof FxRate) {
                return $row['currency'].': '.__('order_ops.fx.none');
            }

            try {
                $converted = app(MoneyFormatter::class)->formatMinor(app(FxConverter::class)->convert($amount, $row['currency'], $rate, $margin), $row['currency'], app()->getLocale());
            } catch (InvalidArgumentException) {
                $converted = '—';
            }

            return (string) __('order_ops.fx.example', [
                'rate' => '1 '.$row['currency'].' = '.FxRateFigure::format($rate),
                'read' => app(ShopClock::class)->panelDateTime($rate->fetched_at),
                'base' => app(MoneyFormatter::class)->formatMinor($amount, $base->code(), app()->getLocale()),
                'converted' => $converted,
                'state' => __($row['checkout_open'] ? 'order_ops.fx.open' : 'order_ops.fx.closed'),
            ]);
        }, $rows);
    }
}
