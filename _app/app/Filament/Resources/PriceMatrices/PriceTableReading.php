<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices;

use App\Filament\Support\PanelMoney;
use App\Models\Activity;
use App\Models\PriceMatrix;
use App\Services\Catalog\MatrixPriceLookup;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Pricing\BillableSizeResolver;
use App\Services\Pricing\PriceMatrixDiff;
use App\Services\Regions\BaseCurrency;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Reading a price table the way it is quoted: widths across, heights down, a trial size priced like the shop prices it, and
 * what putting it in force would change (docs/06-panels/blueprints/admin-price-table.md, AH-03 and AH-04).
 */
final class PriceTableReading
{
    /**
     * Who put this version in use and when, read from the audit log (AH-05); null while it was never activated.
     */
    public static function activation(PriceMatrix $matrix): ?string
    {
        $entry = Activity::query()->where('event', 'activated')->where('subject_type', $matrix->getMorphClass())->where('subject_id', $matrix->getKey())->orderByDesc('id')->first();

        if (! $entry instanceof Activity || $entry->created_at === null) {
            return null;
        }

        $name = $entry->causer?->getAttribute('name');

        return (string) __('order_ops.price_table.activated_by', ['name' => is_string($name) ? $name : '—', 'date' => app(ShopClock::class)->panelDateTime($entry->created_at)]);
    }

    public static function grid(PriceMatrix $matrix): Section
    {
        $diff = app(PriceMatrixDiff::class);
        $amounts = $diff->amounts($matrix->id);
        $previous = $diff->previousOf($matrix);
        $old = $previous instanceof PriceMatrix ? $diff->amounts($previous->id) : null;
        [$widths, $heights] = self::axes($amounts);
        $columns = array_slice($widths, 0, config()->integer('panel_limits.price_table.grid_columns'));

        return Section::make(__('order_ops.price_table.grid'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices') && $columns !== [])->columnSpanFull()->schema([
            RepeatableEntry::make('grid_rows')->hiddenLabel()
                ->state(static fn (): array => array_map(static fn (int $height): array => ['height' => (string) $height, ...self::row($height, $columns, $amounts, $old)], $heights))
                ->table([TableColumn::make(__('order_ops.price_table.height_by_width')), ...array_map(static fn (int $width): TableColumn => TableColumn::make((string) $width), $columns)])
                ->schema([
                    TextEntry::make('height'),
                    ...array_map(static fn (int $width): TextEntry => TextEntry::make('w'.$width)->placeholder('—')
                        ->color(static fn (Get $get): ?string => match ($get('s'.$width)) {
                            'changed' => 'warning', 'added' => 'success', default => null,
                        }), $columns),
                ]),
        ]);
    }

    public static function testSize(): Action
    {
        return Action::make('testSize')->label(__('order_ops.price_table.test_size'))->color('gray')->icon(Heroicon::OutlinedCalculator)->modalSubmitAction(false)
            ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
            ->schema([
                TextInput::make('width_mm')->label(__('order_ops.group.width'))->integer()->minValue(1)->live(onBlur: true),
                TextInput::make('height_mm')->label(__('order_ops.group.height'))->integer()->minValue(1)->live(onBlur: true),
                TextEntry::make('result')->label(__('order_ops.group.result'))->placeholder('—')
                    ->state(static function (PriceMatrix $record, Get $get): ?string {
                        abort_unless((bool) Auth::user()?->can('view_prices'), 403);
                        $width = (int) $get('width_mm');
                        $height = (int) $get('height_mm');

                        return $width > 0 && $height > 0 ? self::quote($record, $width, $height) : null;
                    }),
            ]);
    }

    /**
     * The step a size is billed at and its price in this table, by the rule the shop's price engine uses.
     */
    public static function quote(PriceMatrix $matrix, int $widthMm, int $heightMm): string
    {
        $sizes = app(BillableSizeResolver::class);
        $width = $sizes->roundUp($widthMm);
        $height = $sizes->roundUp($heightMm);
        $amount = app(MatrixPriceLookup::class)->amountMinor($matrix, $width, $height);

        return $amount === null
            ? (string) __('order_ops.price_table.outside', ['width' => $width, 'height' => $height])
            : (string) __('order_ops.price_table.quote', ['width' => $width, 'height' => $height, 'amount' => PanelMoney::format($amount, app(BaseCurrency::class)->code())]);
    }

    public static function activationSummary(PriceMatrix $matrix): string
    {
        $diff = app(PriceMatrixDiff::class);
        $previous = $diff->previousOf($matrix);
        $text = (string) __('admin.price_table.activate_hint');

        if (! $previous instanceof PriceMatrix) {
            return $text;
        }

        $summary = $diff->summary($matrix, $previous);
        $largest = $diff->largestChanges($matrix, $previous);
        $percent = static fn (int $points): string => app(MoneyFormatter::class)->percent($points, app()->getLocale());
        $text .= ' '.__('order_ops.price_table.activation', ['changed' => $summary['changed'], 'added' => $summary['added'], 'removed' => $summary['removed'], 'rise' => $percent($largest['rise_bp']), 'fall' => $percent($largest['fall_bp'])]);

        return max($largest) > config()->integer('pricing.activation_warning_bp') ? $text.' '.__('order_ops.price_table.activation_warning') : $text;
    }

    /**
     * @param  array<string, int>  $amounts
     * @return array{list<int>, list<int>} widths and heights, smallest first
     */
    private static function axes(array $amounts): array
    {
        $widths = [];
        $heights = [];

        foreach (array_keys($amounts) as $key) {
            [$width, $height] = array_map(intval(...), explode('x', $key));
            $widths[$width] = $width;
            $heights[$height] = $height;
        }

        sort($widths);
        sort($heights);

        return [$widths, $heights];
    }

    /**
     * @param  list<int>  $widths
     * @param  array<string, int>  $amounts
     * @param  array<string, int>|null  $old  the version in force; null when there is none to compare with
     * @return array<string, string|null>
     */
    private static function row(int $height, array $widths, array $amounts, ?array $old): array
    {
        $row = [];

        foreach ($widths as $width) {
            $key = PriceMatrixDiff::key($width, $height);
            $row['w'.$width] = isset($amounts[$key]) ? MinorUnits::format($amounts[$key]) : null;
            $row['s'.$width] = match (true) {
                $old === null || ! isset($amounts[$key]) => null,
                ! isset($old[$key]) => 'added',
                $old[$key] !== $amounts[$key] => 'changed',
                default => null,
            };
        }

        return $row;
    }
}
