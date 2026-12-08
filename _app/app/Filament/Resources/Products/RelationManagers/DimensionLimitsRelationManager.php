<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Concerns\ListsAssignedOptions;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductDimensionLimit;
use App\Models\ProductOption;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * Size limits that depend on a chosen option, normally the mechanism (T-2.1.08, KAT-27, Q-45): a row narrows the product limits while
 * its option is chosen. Fabric has no limits of its own. The rows are validated here so the database never holds an empty window.
 */
final class DimensionLimitsRelationManager extends RelationManager
{
    use ListsAssignedOptions;

    /** @var array<int, int>|null */
    private ?array $fabricIds = null;

    #[\Override]
    protected static string $relationship = 'dimensionLimits';

    private const string FIELD_PATH = 'mountedActions.0.data.';

    private const array BOUNDS = ['min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm', 'max_area_mm2'];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('dimension_limits.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('option_id')->label(__('dimension_limits.option'))->required()->searchable()->options(fn (): array => $this->limitableOptions())
                ->disabled(static fn (?ProductDimensionLimit $record): bool => $record instanceof ProductDimensionLimit)
                ->dehydrated(static fn (?ProductDimensionLimit $record): bool => ! $record instanceof ProductDimensionLimit),
            TextInput::make('min_width_mm')->label(__('dimension_limits.min_width'))->integer()->minValue(1),
            TextInput::make('max_width_mm')->label(__('dimension_limits.max_width'))->integer()->minValue(1),
            TextInput::make('min_height_mm')->label(__('dimension_limits.min_height'))->integer()->minValue(1),
            TextInput::make('max_height_mm')->label(__('dimension_limits.max_height'))->integer()->minValue(1),
            TextInput::make('max_area_mm2')->label(__('dimension_limits.max_area'))->helperText(__('dimension_limits.max_area_hint'))->integer()->minValue(1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.dimension_limit.one'))
            ->pluralModelLabel((string) __('model_labels.relation.dimension_limit.many'))
            ->columns([
                TextColumn::make('option')->label(__('dimension_limits.option'))->state(fn (ProductDimensionLimit $record): string => $this->options()[$record->option_id] ?? '#'.$record->option_id),
                TextColumn::make('width')->label(__('dimension_limits.width'))->state(static fn (ProductDimensionLimit $record): string => self::range($record->min_width_mm, $record->max_width_mm)),
                TextColumn::make('height')->label(__('dimension_limits.height'))->state(static fn (ProductDimensionLimit $record): string => self::range($record->min_height_mm, $record->max_height_mm)),
                TextColumn::make('max_area_mm2')->label(__('dimension_limits.max_area_column'))->state(static fn (ProductDimensionLimit $record): string => $record->max_area_mm2 === null ? '—' : (Number::format($record->max_area_mm2 / 1000000, 2) ?: '—')),
            ])
            ->headerActions([CreateAction::make()->using(fn (array $data): Model => $this->save(new ProductDimensionLimit, $data))])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data): Model => $this->save($record instanceof ProductDimensionLimit ? $record : new ProductDimensionLimit, $data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(ProductDimensionLimit $limit, array $data): ProductDimensionLimit
    {
        $values = [];

        foreach (self::BOUNDS as $bound) {
            $values[$bound] = ($data[$bound] ?? null) === null || $data[$bound] === '' ? null : (int) $data[$bound];
        }

        $this->guard($limit, $data, $values);

        $limit->forceFill([...$values, 'product_id' => $this->getOwnerRecord()->getKey(), 'option_id' => $limit->exists ? $limit->option_id : (int) $data['option_id']])->save();

        return $limit;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, int|null>  $values
     */
    private function guard(ProductDimensionLimit $limit, array $data, array $values): void
    {
        if (array_filter($values, static fn (?int $value): bool => $value !== null) === []) {
            throw ValidationException::withMessages([self::FIELD_PATH.'min_width_mm' => (string) __('dimension_limits.empty')]);
        }

        foreach ([['min_width_mm', 'max_width_mm'], ['min_height_mm', 'max_height_mm']] as [$min, $max]) {
            if ($values[$min] !== null && $values[$max] !== null && $values[$min] > $values[$max]) {
                throw ValidationException::withMessages([self::FIELD_PATH.$max => (string) __('dimension_limits.inverted')]);
            }
        }

        $optionId = $limit->exists ? $limit->option_id : (int) $data['option_id'];

        if (! array_key_exists($optionId, $this->limitableOptions())) {
            throw ValidationException::withMessages([self::FIELD_PATH.'option_id' => (string) __('dimension_limits.not_limitable')]);
        }

        $duplicate = ProductDimensionLimit::query()->where('product_id', $this->getOwnerRecord()->getKey())->where('option_id', $optionId)
            ->when($limit->exists, static fn ($query) => $query->whereKeyNot($limit->getKey()))->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([self::FIELD_PATH.'option_id' => (string) __('dimension_limits.duplicate')]);
        }
    }

    /**
     * Active options of this product, except the fabric group: limits belong to the product and to mechanisms, not to fabrics (Q-45).
     *
     * @return array<int, string>
     */
    private function limitableOptions(): array
    {
        $active = ProductOption::query()->where('product_id', $this->getOwnerRecord()->getKey())->where('is_active', true)->pluck('option_id')->all();

        return array_filter($this->options(), fn (string $label, int $id): bool => in_array($id, $active, true) && ! in_array($id, $this->fabricOptionIds(), true), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @return array<int, int>
     */
    private function fabricOptionIds(): array
    {
        return $this->fabricIds ??= $this->readFabricOptionIds();
    }

    /**
     * @return array<int, int>
     */
    private function readFabricOptionIds(): array
    {
        return Option::query()->whereHas('group', static fn ($query) => $query->where('code_key', OptionGroup::FABRIC_CODE))->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
    }

    private static function range(?int $min, ?int $max): string
    {
        return $min === null && $max === null ? '—' : ($min ?? '…').'–'.($max ?? '…');
    }
}
