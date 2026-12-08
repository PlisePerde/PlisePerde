<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes;

use App\Enums\ProductType;
use App\Enums\RecipeMaterialRole;
use App\Enums\RecipeOutputKey;
use App\Enums\RecipeStatus;
use App\Exceptions\Production\RecipeEditorException;
use App\Filament\Resources\Recipes\Pages\CreateRecipe;
use App\Filament\Resources\Recipes\Pages\EditRecipe;
use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Filament\Resources\Recipes\Pages\ViewRecipe;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\MissingPrerequisite;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\BillOfMaterial;
use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Production\Formula\FormulaPreview;
use App\Services\Production\RecipeDiff;
use App\Services\Production\RecipeEditor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Production recipes (docs/06-panels/blueprints/admin-recipe.md): versioned material and cut-size lines with safe formulas.
 * Only drafts are edited; activation supersedes the previous version (SIP-11); versions are never deleted.
 */
final class RecipeResource extends Resource
{
    private const int WHOLE_BP = 10000;

    #[\Override]
    protected static ?string $model = BillOfMaterial::class;

    #[\Override]
    protected static ?string $slug = 'recipe';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    public static function form(Schema $schema): Schema
    {
        $isMaterial = static fn (Get $get): bool => $get('kind') === 'material';
        $isOutput = static fn (Get $get): bool => $get('kind') === 'output';

        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                MissingPrerequisite::product()->visible(static fn (): bool => ! MissingPrerequisite::hasProduct()),
                Select::make('product_id')->label(__('admin.recipes.product'))->helperText(__('admin.recipes.product_hint'))->noOptionsMessage(__('admin.recipes.product_empty'))->required()->searchable()->options(static fn (): array => self::searchProducts(''))->getSearchResultsUsing(static fn (string $search): array => self::searchProducts($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value))
                    ->disabled(static fn (?BillOfMaterial $record): bool => $record instanceof BillOfMaterial)->dehydrated(static fn (?BillOfMaterial $record): bool => ! $record instanceof BillOfMaterial),
                Textarea::make('notes')->label(__('admin.recipes.notes'))->maxLength(2000)->rows(2)->columnSpanFull(),
            ]),
            FormLayout::card(__('form_layout.cards.recipe_lines'), [
                MissingPrerequisite::material()->visible(static fn (): bool => ! MissingPrerequisite::hasMaterial()),
                Repeater::make('lines')->label(__('admin.recipes.lines'))->required()->minItems(1)->maxItems(60)->reorderable()->columnSpanFull()
                    ->itemLabel(static fn (array $state, int $index): string => __('panel_columns.recipe_line', ['number' => $index + 1]).' · '.__('admin.recipes.kinds.'.($state['kind'] ?? 'material')))
                    ->schema([
                        Select::make('kind')->label(__('admin.recipes.kind'))->required()->live()->default('material')
                            ->options(['material' => __('admin.recipes.kinds.material'), 'output' => __('admin.recipes.kinds.output')]),
                        Select::make('material_source')->label(__('admin.recipes.source'))->live()->visible($isMaterial)->required($isMaterial)
                            ->options(['fixed' => __('admin.recipes.sources.fixed'), 'selected_option' => __('admin.recipes.sources.selected_option')]),
                        Select::make('material_id')->label(__('admin.recipes.material'))->searchable()->options(static fn (): array => CatalogOptions::materials(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::materials($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::materialLabel($value))
                            ->visible(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'fixed')->required(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'fixed'),
                        Select::make('option_group_id')->label(__('admin.recipes.group'))->options(static fn (): array => self::groupOptions())
                            ->visible(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'selected_option')->required(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'selected_option'),
                        Select::make('material_role')->label(__('admin.recipes.role'))->options(EnumOptions::for(RecipeMaterialRole::class))
                            ->visible(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'selected_option')->required(static fn (Get $get): bool => $get('kind') === 'material' && $get('material_source') === 'selected_option'),
                        Select::make('output_key')->label(__('admin.recipes.output_key'))->options(EnumOptions::for(RecipeOutputKey::class))
                            ->visible($isOutput)->required($isOutput),
                        TextInput::make('cut_label')->label(__('admin.recipes.cut_label'))->maxLength(100)->visible($isOutput),
                        TextInput::make('quantity_formula')->label(__('admin.recipes.formula'))->required()->maxLength(500)->extraInputAttributes(['class' => 'tabular-nums'])->helperText(__('admin.recipes.formula_help'))
                            // The result for a sample curtain, from the production evaluator (spec 028).
                            ->live(onBlur: true)->hint(static fn (?string $state): ?string => self::formulaHint((string) $state)),
                        // Typed as a percentage ("5"), stored as basis points (500) like the material's own default (AV-05).
                        MinorUnitInput::percent('waste_bp')->label(__('order_ops.material.waste_percent'))->suffix('%')->default('0')->visible($isMaterial)
                            ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                                if (is_scalar($value) && preg_match(MinorUnitInput::PATTERN, (string) $value) === 1 && MinorUnitInput::parse((string) $value) > self::WHOLE_BP) {
                                    $fail((string) __('order_ops.material.waste_range'));
                                }
                            }),
                        Select::make('round_mode')->label(__('admin.recipes.round'))->default('nearest')->visible($isOutput)
                            ->options(['up' => __('admin.recipes.rounds.up'), 'down' => __('admin.recipes.rounds.down'), 'nearest' => __('admin.recipes.rounds.nearest')]),
                        Repeater::make('conditions')->label(__('admin.recipes.conditions'))->columnSpanFull()->defaultItems(0)
                            ->schema([
                                Select::make('option_group_id')->label(__('admin.recipes.group'))->required()->live()->options(static fn (): array => self::groupOptions()),
                                Select::make('option_id')->label(__('admin.recipes.option'))->required()->options(static fn (Get $get): array => self::optionOptions((int) $get('option_group_id'))),
                            ])->columns(2),
                    ])->columns(2),
            ]),
        ]);
    }

    private static function formulaHint(string $formula): ?string
    {
        if (trim($formula) === '') {
            return null;
        }

        $value = app(FormulaPreview::class)->sample($formula);

        return $value === null
            ? (string) __('admin_operations.formula.invalid')
            : (string) __('admin_operations.formula.sample', ['width' => FormulaPreview::SAMPLE_WIDTH_MM, 'height' => FormulaPreview::SAMPLE_HEIGHT_MM, 'value' => $value]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product')->label(__('admin.recipes.product'))->state(static fn (BillOfMaterial $record): string => (string) ($record->getAttribute('product_name') ?? '#'.$record->product_id))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'product_id', 'product_translations', 'name', $search, 'product_id')),
                TextColumn::make('version')->label(__('admin.recipes.version'))->prefix('v'),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.recipes.statuses.'.$state)),
                TextColumn::make('line_count')->label(__('admin.recipes.lines'))->state(static fn (BillOfMaterial $record): int => (int) $record->getAttribute('line_total')),
                TextColumn::make('activated_at')->label(__('admin.recipes.activated'))->dateTime(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect([
                'product_name' => RowLookup::translated('product_translations', 'name', 'product_id', 'bill_of_materials', 'product_id', app(Locales::class)->default()->code),
                'line_total' => RowLookup::count('bom_lines', 'bill_of_materials_id', 'bill_of_materials'),
            ]))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(RecipeStatus::class)),
                SelectFilter::make('product')->label(__('admin.recipes.product'))->attribute('product_id')->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => self::searchProducts($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value))->options(static fn (): array => self::searchProducts('')),
            ])
            // A version in force or replaced is history: the service refuses a change, so the actions are not offered to anyone.
            ->recordActions([ViewAction::make(), EditAction::make()->visible(static fn (BillOfMaterial $record): bool => self::isDraft($record) && self::may('update', $record)), SimulateRecipeAction::make(), self::activateAction(), self::newVersionAction()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecipes::route('/'),
            'create' => CreateRecipe::route('/create'),
            'view' => ViewRecipe::route('/{record}'),
            'edit' => EditRecipe::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.recipe');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.recipes.title');
    }

    /**
     * Only made-to-measure products that track stock can have a recipe.
     *
     * @return array<int, string>
     */
    private static function searchProducts(string $search): array
    {
        return CatalogOptions::products($search, static fn (QueryBuilder $query): QueryBuilder => $query
            ->where('products.type', ProductType::MadeToMeasure->value)->where('products.has_stock_tracking', true));
    }

    /**
     * @return array<int, string>
     */
    private static function groupOptions(): array
    {
        return DB::table('option_groups as g')->leftJoin('option_group_translations as t', static function ($join): void {
            $join->on('t.option_group_id', '=', 'g.id')->where('t.locale', app(Locales::class)->default()->code);
        })->orderBy('g.sort_order')->get(['g.id', 'g.code_key', 't.name'])
            ->mapWithKeys(static fn (object $group): array => [(int) $group->id => (string) ($group->name ?? $group->code_key)])->all();
    }

    /**
     * @return array<int, string>
     */
    private static function optionOptions(int $groupId): array
    {
        return DB::table('options as o')->leftJoin('option_translations as t', static function ($join): void {
            $join->on('t.option_id', '=', 'o.id')->where('t.locale', app(Locales::class)->default()->code);
        })->where('o.option_group_id', $groupId)->orderBy('o.sort_order')->get(['o.id', 'o.value_key', 't.name'])
            ->mapWithKeys(static fn (object $option): array => [(int) $option->id => (string) ($option->name ?? $option->value_key)])->all();
    }

    private static function activateAction(): Action
    {
        return Action::make('activate')->label(__('admin.recipes.activate'))->requiresConfirmation()->color('success')
            ->modalDescription(static fn (BillOfMaterial $record): string => self::changes($record))
            ->visible(static fn (BillOfMaterial $record): bool => self::isDraft($record) && self::may('update', $record))
            ->action(static function (BillOfMaterial $record): void {
                abort_unless(self::isDraft($record) && self::may('update', $record), 403);

                try {
                    app(RecipeEditor::class)->activate($record);
                    Notification::make()->title(__('admin.recipes.activated_done'))->success()->send();
                } catch (RecipeEditorException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();
                }
            });
    }

    public static function isDraft(BillOfMaterial $recipe): bool
    {
        return $recipe->status === RecipeStatus::Draft->value;
    }

    /**
     * What the draft changes against the version in force, read before it takes over.
     */
    private static function changes(BillOfMaterial $record): string
    {
        $diff = app(RecipeDiff::class)->againstActive($record);

        if ($diff === null) {
            return (string) __('order_ops.recipe.first_version');
        }

        if ($diff['added'] === [] && $diff['removed'] === []) {
            return (string) __('order_ops.recipe.no_change');
        }

        return implode(' ', array_filter([
            $diff['added'] === [] ? null : (string) __('order_ops.recipe.added', ['lines' => implode('; ', $diff['added'])]),
            $diff['removed'] === [] ? null : (string) __('order_ops.recipe.removed', ['lines' => implode('; ', $diff['removed'])]),
        ]));
    }

    private static function newVersionAction(): Action
    {
        return Action::make('newVersion')->label(__('admin.recipes.new_version'))
            ->visible(static fn (): bool => self::may('create', BillOfMaterial::class))
            ->action(static function (BillOfMaterial $record): void {
                abort_unless(self::may('create', BillOfMaterial::class), 403);

                app(RecipeEditor::class)->newVersionFrom($record, Auth::id());
                Notification::make()->title(__('admin.recipes.new_version_done'))->success()->send();
            });
    }

    private static function may(string $ability, BillOfMaterial|string $subject): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can($ability, $subject);
    }
}
