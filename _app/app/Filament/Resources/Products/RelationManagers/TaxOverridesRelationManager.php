<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\TaxMode;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\MinorUnitInput;
use App\Models\ProductZoneTaxOverride;
use App\Models\Zone;
use App\Services\Localization\MoneyFormatter;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * VAT mode of one product in one zone, overriding the zone's mode (T-2.4.06, FYT-34, BLG-20…BLG-25): `domestic` (zone rule),
 * `exempt` (0 %) or `custom` (a percentage typed here, stored as numerator / 10 000 so 8.5 % is exact).
 */
final class TaxOverridesRelationManager extends RelationManager
{
    private const int DENOMINATOR = 10_000;

    private const int MAX_BASIS_POINTS = 10_000;

    #[\Override]
    protected static string $relationship = 'taxOverrides';

    private const string FIELD_PATH = 'mountedActions.0.data.';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('product_tax.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('zone_id')->label(__('product_tax.zone'))->required()->options(fn (): array => $this->zones())
                ->disabled(static fn (?ProductZoneTaxOverride $record): bool => $record instanceof ProductZoneTaxOverride)
                ->dehydrated(static fn (?ProductZoneTaxOverride $record): bool => ! $record instanceof ProductZoneTaxOverride),
            Select::make('tax_mode')->label(__('product_tax.mode'))->required()->live()->options(EnumOptions::for(TaxMode::class)),
            MinorUnitInput::percent('rate_percent')->label(__('product_tax.rate'))->suffix('%')
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_scalar($value) && MinorUnitInput::parse((string) $value) > self::MAX_BASIS_POINTS) {
                        $fail((string) __('product_form.rate_too_high'));
                    }
                })
                ->visible(static fn (Get $get): bool => $get('tax_mode') === TaxMode::Custom->value)
                ->required(static fn (Get $get): bool => $get('tax_mode') === TaxMode::Custom->value)
                ->afterStateHydrated(static function (TextInput $component, ?ProductZoneTaxOverride $record): void {
                    if ($record instanceof ProductZoneTaxOverride && $record->rate_numerator !== null && $record->rate_denominator !== null) {
                        $component->state(MinorUnitInput::format(self::percentBasisPoints($record->rate_numerator, $record->rate_denominator)));
                    }
                }),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.tax_override.one'))
            ->pluralModelLabel((string) __('model_labels.relation.tax_override.many'))
            ->columns([
                TextColumn::make('zone')->label(__('product_tax.zone'))->state(fn (ProductZoneTaxOverride $record): string => $this->zones()[$record->zone_id] ?? '#'.$record->zone_id),
                TextColumn::make('tax_mode')->label(__('product_tax.mode'))->formatStateUsing(static fn (string $state): string => (string) __('product_tax.modes.'.$state)),
                TextColumn::make('rate')->label(__('product_tax.rate'))->state(static fn (ProductZoneTaxOverride $record): string => $record->tax_mode === TaxMode::Custom->value && $record->rate_numerator !== null && $record->rate_denominator !== null ? app(MoneyFormatter::class)->percent(self::percentBasisPoints($record->rate_numerator, $record->rate_denominator), app()->getLocale()) : '—'),
            ])
            ->headerActions([CreateAction::make()->using(fn (array $data): Model => $this->save(new ProductZoneTaxOverride, $data))])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data): Model => $this->save($record instanceof ProductZoneTaxOverride ? $record : new ProductZoneTaxOverride, $data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * The stored fraction as hundredths of a percent, with integer maths (half up).
     */
    private static function percentBasisPoints(int $numerator, int $denominator): int
    {
        return intdiv($numerator * 10_000 * 2 + $denominator, $denominator * 2);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(ProductZoneTaxOverride $override, array $data): ProductZoneTaxOverride
    {
        $zoneId = $override->exists ? $override->zone_id : (int) $data['zone_id'];

        if (! array_key_exists($zoneId, $this->zones())) {
            throw ValidationException::withMessages([self::FIELD_PATH.'zone_id' => (string) __('product_tax.unknown_zone')]);
        }

        $duplicate = ProductZoneTaxOverride::query()->where('product_id', $this->getOwnerRecord()->getKey())->where('zone_id', $zoneId)
            ->when($override->exists, static fn ($query) => $query->whereKeyNot($override->getKey()))->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([self::FIELD_PATH.'zone_id' => (string) __('product_tax.duplicate')]);
        }

        $mode = (string) $data['tax_mode'];
        $custom = $mode === TaxMode::Custom->value;

        $override->forceFill([
            'product_id' => $this->getOwnerRecord()->getKey(),
            'zone_id' => $zoneId,
            'tax_mode' => $mode,
            'rate_numerator' => $custom ? intdiv((int) $data['rate_percent'] * self::DENOMINATOR, 10_000) : null,
            'rate_denominator' => $custom ? self::DENOMINATOR : null,
        ])->save();

        return $override;
    }

    /**
     * @return array<int, string>
     */
    private function zones(): array
    {
        return Zone::query()->orderBy('sort_order')->orderBy('id')->pluck('code_key', 'id')->all();
    }
}
