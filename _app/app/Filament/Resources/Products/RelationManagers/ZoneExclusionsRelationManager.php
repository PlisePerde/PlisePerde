<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Models\ProductZoneExclusion;
use App\Services\Localization\Locales;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The zones a product is not sold in (BLG-10): a cart line of it is marked "not sold in this region" there and checkout does not
 * go on until it is removed. No row means the product is sold wherever the zone sells.
 */
final class ZoneExclusionsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'zoneExclusions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('product_tax.exclusions');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('zone_id')->label(__('product_tax.zone'))->required()
                ->options(fn (): array => array_diff_key($this->zones(), array_flip($this->excludedZoneIds())))
                ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (in_array((int) $value, $this->excludedZoneIds(), true)) {
                        $fail((string) __('product_tax.exclusion_duplicate'));
                    }
                }),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.zone_exclusion.one'))
            ->pluralModelLabel((string) __('model_labels.relation.zone_exclusion.many'))
            ->columns([
                TextColumn::make('zone')->label(__('product_tax.zone'))->state(fn (ProductZoneExclusion $record): string => $this->zones()[$record->zone_id] ?? '#'.$record->zone_id),
                TextColumn::make('created_at')->label(__('product_tax.excluded_since'))->dateTime(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([DeleteAction::make()]);
    }

    /**
     * @return list<int>
     */
    private function excludedZoneIds(): array
    {
        return array_values(ProductZoneExclusion::query()->where('product_id', $this->getOwnerRecord()->getKey())->pluck('zone_id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * @return array<int, string> zone id => name in the default language
     */
    private function zones(): array
    {
        return DB::table('zones')->leftJoin('zone_translations', static fn ($join) => $join->on('zone_translations.zone_id', '=', 'zones.id')->where('zone_translations.locale', app(Locales::class)->default()->code))
            ->orderBy('zones.sort_order')->orderBy('zones.id')->get(['zones.id', 'zones.code_key', 'zone_translations.name'])
            ->mapWithKeys(static fn (object $zone): array => [(int) $zone->id => (string) ($zone->name ?? $zone->code_key)])->all();
    }
}
