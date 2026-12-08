<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\DimensionAxis;
use App\Enums\OptionRuleKind;
use App\Exceptions\Catalog\OptionRuleRefused;
use App\Filament\Concerns\ListsAssignedOptions;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\OptionRule;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Services\Catalog\OptionRuleWriter;
use App\Services\Localization\Locales;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Compatibility rules of this product's options (T-2.1.07, SCT-07): "if this option is chosen, that other option is required /
 * not allowed / its group appears", or a size limit. Only fixed kinds, never free text or code. The fields a kind does not use
 * are emptied on save so the row satisfies the database CHECKs.
 */
final class OptionRulesRelationManager extends RelationManager
{
    use ListsAssignedOptions;

    #[\Override]
    protected static string $relationship = 'optionRules';

    private const string FIELD_PATH = 'mountedActions.0.data.';

    /** @var array<int, string>|null */
    private ?array $groupLabels = null;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.catalog.rules.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('rule_kind')->label(__('admin.catalog.rules.kind'))->required()->live()->options(array_combine(array_map(static fn (OptionRuleKind $kind): string => $kind->value, OptionRuleKind::cases()), array_map(static fn (OptionRuleKind $kind): string => (string) __('admin.catalog.rules.kinds.'.$kind->value), OptionRuleKind::cases()))),
            Select::make('if_option_id')->label(__('admin.catalog.rules.if_option'))->required()->searchable()->options(fn (): array => $this->options()),
            Select::make('then_option_group_id')->label(__('admin.catalog.rules.then_group'))->live()->searchable()->options(fn (): array => $this->groups())
                ->visible(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::TARGET_KINDS, true))->required(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::TARGET_KINDS, true)),
            Select::make('then_option_id')->label(__('admin.catalog.rules.then_option'))->searchable()->options(fn (Get $get): array => $this->options((int) $get('then_option_group_id')))
                ->visible(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::PINNED_KINDS, true))->required(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::PINNED_KINDS, true)),
            Select::make('dimension_axis')->label(__('admin.catalog.rules.axis'))->options(['width' => __('admin.catalog.rules.axes.width'), 'height' => __('admin.catalog.rules.axes.height'), 'area' => __('admin.catalog.rules.axes.area')])
                ->visible(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::SIZE_KINDS, true))->required(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::SIZE_KINDS, true)),
            TextInput::make('dimension_value_mm')->label(__('admin.catalog.rules.value'))->helperText(__('admin.catalog.rules.value_hint'))->integer()->minValue(1)
                ->visible(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::SIZE_KINDS, true))->required(static fn (Get $get): bool => in_array($get('rule_kind'), OptionRuleWriter::SIZE_KINDS, true)),
            Toggle::make('is_active')->label(__('admin.catalog.is_active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.option_rule.one'))
            ->pluralModelLabel((string) __('model_labels.relation.option_rule.many'))
            ->columns([
                TextColumn::make('rule_kind')->label(__('admin.catalog.rules.kind'))->formatStateUsing(static fn (OptionRuleKind $state): string => (string) __('admin.catalog.rules.kinds.'.$state->value)),
                TextColumn::make('if_option_id')->label(__('admin.catalog.rules.if_option'))->state(fn (OptionRule $record): string => $this->label($record->if_option_id)),
                TextColumn::make('target')->label(__('admin.catalog.rules.target'))->state(fn (OptionRule $record): string => $this->target($record)),
                IconColumn::make('is_active')->label(__('admin.catalog.is_active'))->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->using(fn (array $data): Model => $this->save(new OptionRule, $data)),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data): Model => $this->save($record instanceof OptionRule ? $record : new OptionRule, $data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(OptionRule $rule, array $data): OptionRule
    {
        $product = $this->getOwnerRecord();
        assert($product instanceof Product);

        try {
            return app(OptionRuleWriter::class)->save($product, $rule, $data);
        } catch (OptionRuleRefused $refused) {
            throw ValidationException::withMessages([self::FIELD_PATH.$refused->field => $refused->getMessage()]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function groups(): array
    {
        return $this->groupLabels ??= $this->readGroups();
    }

    /**
     * @return array<int, string>
     */
    private function readGroups(): array
    {
        $locale = app(Locales::class)->default()->code;
        $assigned = ProductOptionGroup::query()->where('product_id', $this->getOwnerRecord()->getKey())->pluck('option_group_id')->all();

        return OptionGroup::query()->with('translations')->whereIn('id', $assigned)->get()->mapWithKeys(static fn (OptionGroup $group): array => [$group->id => (string) ($group->translated('name', $locale) ?? $group->code_key)])->all();
    }

    private function label(?int $optionId): string
    {
        return $optionId === null ? '—' : ($this->options()[$optionId] ?? '#'.$optionId);
    }

    private function target(OptionRule $rule): string
    {
        if (in_array($rule->rule_kind->value, OptionRuleWriter::SIZE_KINDS, true)) {
            return __('admin.catalog.rules.axes.'.($rule->dimension_axis instanceof DimensionAxis ? $rule->dimension_axis->value : 'width')).' '.($rule->rule_kind->value === 'dimension_min' ? '≥' : '≤').' '.$rule->dimension_value_mm;
        }

        return $rule->then_option_id !== null ? $this->label($rule->then_option_id) : (string) ($this->groups()[(int) $rule->then_option_group_id] ?? '—');
    }
}
