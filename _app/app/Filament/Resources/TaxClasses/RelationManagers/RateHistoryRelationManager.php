<?php

declare(strict_types=1);

namespace App\Filament\Resources\TaxClasses\RelationManagers;

use App\Models\ZoneTaxRule;
use App\Services\Regions\TaxRateForm;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The VAT rates a tax class has had in every zone, newest first (AJ-02). Read-only: rates are changed on the zone's own screen, where
 * the used-rate guard lives.
 */
final class RateHistoryRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'rateHistory';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('price_table_default.history');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.rate_history.one'))
            ->pluralModelLabel((string) __('model_labels.relation.rate_history.many'))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->select('zone_tax_rules.*')
                ->selectSub('SELECT code_key FROM zones WHERE zones.id = zone_tax_rules.zone_id', 'zone_name')
                ->orderByDesc('valid_from'))
            ->recordTitleAttribute('tax_code')
            ->columns([
                TextColumn::make('zone_id')->label(__('price_table_default.zone'))->formatStateUsing(static fn (ZoneTaxRule $record): string => (string) $record->getAttribute('zone_name')),
                TextColumn::make('rate_numerator')->label(__('price_table_default.rate'))->state(static fn (ZoneTaxRule $record): string => '%'.TaxRateForm::toPercent($record->rate_numerator, $record->rate_denominator)),
                TextColumn::make('valid_from')->label(__('price_table_default.valid_from'))->date(),
                TextColumn::make('valid_until')->label(__('price_table_default.valid_until'))->date()->placeholder('—'),
            ])
            ->paginated([10, 25]);
    }
}
