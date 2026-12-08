<?php

declare(strict_types=1);

namespace App\Filament\Resources\FxRates;

use App\Enums\FxRateSource;
use App\Filament\Resources\FxRates\Pages\ListFxRates;
use App\Models\FxRate;
use App\Models\User;
use App\Services\Regions\CurrentFxRates;
use App\Services\Regions\FxRateFigure;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Exchange rates at /admin/fx-rate/ (BLG-15…BLG-19): an immutable history. Rows are never edited or deleted; an admin adds a
 * manual rate from the list page.
 */
final class FxRateResource extends Resource
{
    #[\Override]
    protected static ?string $model = FxRate::class;

    #[\Override]
    protected static ?string $slug = 'fx-rate';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rate_date')->label(__('admin.regions.rate_date'))->date()->sortable(),
                TextColumn::make('base_currency_code')->label(__('admin.regions.currency'))->badge(),
                TextColumn::make('in_use')->label(__('order_ops.fx.in_use'))->badge()->color('success')
                    ->state(static function (FxRate $record): ?string {
                        // Read once per request: every row asks the same question.
                        $ids = once(static fn (): array => app(CurrentFxRates::class)->idsInUse());

                        return in_array($record->id, $ids, true) ? (string) __('order_ops.fx.in_use_badge') : null;
                    }),
                TextColumn::make('rate_numerator')->label(__('admin.regions.fx_rate'))->state(static fn (FxRate $record): string => FxRateFigure::format($record)),
                TextColumn::make('rate_kind')->label(__('admin.regions.rate_kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('settings_choices.regions_fx_rate_type.'.$state)),
                TextColumn::make('source')->label(__('admin.regions.source'))->badge()->formatStateUsing(static fn (FxRateSource $state): string => (string) __('admin_list_filters.fx_sources.'.$state->value)),
                IconColumn::make('is_stale')->label(__('admin.regions.stale'))->boolean(),
                TextColumn::make('entered_by')->label(__('order_ops.fx.entered_by'))->placeholder('—')
                    ->state(static fn (FxRate $record): ?string => ($id = $record->getAttribute('created_by_user_id')) === null ? null : once(static fn (): array => User::query()->whereIn('id', FxRate::query()->whereNotNull('created_by_user_id')->distinct()->select('created_by_user_id'))->pluck('name', 'id')->all())[$id] ?? null),
                TextColumn::make('fetched_at')->label(__('admin.notifications.when'))->dateTime()->sortable(),
            ])
            ->defaultSort('fetched_at', 'desc')
            ->filters([
                SelectFilter::make('base_currency_code')->label(__('admin_list_filters.base_currency'))
                    ->options(static fn (): array => FxRate::query()->distinct()->orderBy('base_currency_code')->pluck('base_currency_code', 'base_currency_code')->all()),
                SelectFilter::make('rate_kind')->label(__('admin_list_filters.rate_kind'))->options((array) __('settings_choices.regions_fx_rate_type')),
                SelectFilter::make('source')->label(__('admin.regions.source'))->options((array) __('admin_list_filters.fx_sources')),
                TernaryFilter::make('is_stale')->label(__('admin_list_filters.stale')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListFxRates::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.regions.fx_rate');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.regions.fx_rates');
    }
}
