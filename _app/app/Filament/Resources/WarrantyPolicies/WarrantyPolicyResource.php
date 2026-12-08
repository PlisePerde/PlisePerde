<?php

declare(strict_types=1);

namespace App\Filament\Resources\WarrantyPolicies;

use App\Enums\WarrantyComponent;
use App\Filament\Resources\WarrantyPolicies\Pages\CreateWarrantyPolicy;
use App\Filament\Resources\WarrantyPolicies\Pages\EditWarrantyPolicy;
use App\Filament\Resources\WarrantyPolicies\Pages\ListUncoveredProducts;
use App\Filament\Resources\WarrantyPolicies\Pages\ListWarrantyPolicies;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Support\CatalogOptions;
use App\Models\WarrantyPolicy;
use App\Services\Localization\Locales;
use App\Settings\ReturnSettings;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Warranty terms per product, per option or per category and component, in months (IAD-61, R-02). A term applies to a product's orders
 * through the product itself, through a chosen option or through one of its categories; the product term wins, then the option term,
 * then the category term, for the same component.
 * Terms are switched off, never deleted: orders keep their own copy (IAD-63).
 */
final class WarrantyPolicyResource extends Resource
{
    #[\Override]
    protected static ?string $model = WarrantyPolicy::class;

    #[\Override]
    protected static ?string $slug = 'warranty-policy';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            Text::make(__('order_ops.warranty.effect'))->color('gray')->columnSpanFull(),
            Callout::make(__('warranty_minimum.title'))->description(__('warranty_minimum.body'))->warning()->columnSpanFull()
                ->visible(static fn (): bool => self::minimumIsMissing()),
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('target')->label(__('admin.warranty.target'))->required()->live()->dehydrated(false)->default('product')
                    ->options(['product' => __('admin.warranty.targets.product'), 'option' => __('admin.warranty.targets.option'), 'category' => __('admin.warranty.targets.category')])
                    ->afterStateHydrated(static function (Select $component, ?WarrantyPolicy $record): void {
                        $component->state(match (true) {
                            ! $record instanceof WarrantyPolicy => 'product',
                            $record->category_id !== null => 'category',
                            $record->option_id !== null => 'option',
                            default => 'product',
                        });
                    }),
                Select::make('product_id')->label(__('admin.warranty.product'))->searchable()->options(static fn (): array => CatalogOptions::products(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value))
                    ->visible(static fn (Get $get): bool => $get('target') === 'product')->required(static fn (Get $get): bool => $get('target') === 'product')
                    ->dehydratedWhenHidden()->dehydrateStateUsing(static fn (mixed $state, Get $get): mixed => $get('target') === 'product' ? $state : null),
                Select::make('option_id')->label(__('admin.warranty.option'))->searchable()->options(static fn (): array => CatalogOptions::optionValues(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::optionValues($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::optionValueLabel($value))
                    ->visible(static fn (Get $get): bool => $get('target') === 'option')->required(static fn (Get $get): bool => $get('target') === 'option')
                    ->dehydratedWhenHidden()->dehydrateStateUsing(static fn (mixed $state, Get $get): mixed => $get('target') === 'option' ? $state : null),
                Select::make('category_id')->label(__('admin.warranty.category'))->helperText(__('admin.warranty.category_hint'))->searchable()->options(static fn (): array => CatalogOptions::categories(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::categories($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::categoryLabel($value))
                    ->visible(static fn (Get $get): bool => $get('target') === 'category')->required(static fn (Get $get): bool => $get('target') === 'category')
                    ->dehydratedWhenHidden()->dehydrateStateUsing(static fn (mixed $state, Get $get): mixed => $get('target') === 'category' ? $state : null),
                Select::make('component_key')->label(__('admin.warranty.component'))->required()->live()->options(EnumOptions::for(WarrantyComponent::class))
                    ->rules([static fn (Get $get, ?WarrantyPolicy $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        if (self::termExists($get('target') === 'product' ? $get('product_id') : null, $get('target') === 'option' ? $get('option_id') : null, $get('target') === 'category' ? $get('category_id') : null, (string) $value, $record?->getKey())) {
                            $fail((string) __('admin.warranty.duplicate'));
                        }
                    }])
                                // The known motor term is proposed when the motor component is chosen (IAD-61); staff may change it.
                    ->afterStateUpdated(static function (mixed $state, Get $get, Set $set): void {
                        $component = $state instanceof WarrantyComponent ? $state->value : (string) $state;
                        $default = config()->array('panel_limits.warranty.default_months')[$component] ?? null;

                        if ($default !== null && blank($get('warranty_months'))) {
                            $set('warranty_months', $default);
                        }
                    }),
                TextInput::make('warranty_months')->label(__('admin.warranty.months'))->required()->integer()->minValue(static fn (): int => app(ReturnSettings::class)->min_warranty_months ?? 1)->maxValue(config()->integer('panel_limits.warranty.max_months')),
                Toggle::make('is_active')->label(__('admin.warranty.active'))->default(true),
            ]),
        ]);
    }

    /** One term per product or option and component (ADR 0080): the database refuses a second one, so the form says so first. */
    private static function termExists(mixed $productId, mixed $optionId, mixed $categoryId, string $component, mixed $ignoreId): bool
    {
        return WarrantyPolicy::query()
            ->where('component_key', $component)
            ->when($productId === null || $productId === '', static fn (Builder $query): Builder => $query->whereNull('product_id'), static fn (Builder $query): Builder => $query->where('product_id', $productId))
            ->when($optionId === null || $optionId === '', static fn (Builder $query): Builder => $query->whereNull('option_id'), static fn (Builder $query): Builder => $query->where('option_id', $optionId))
            ->when($categoryId === null || $categoryId === '', static fn (Builder $query): Builder => $query->whereNull('category_id'), static fn (Builder $query): Builder => $query->where('category_id', $categoryId))
            ->when($ignoreId !== null, static fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->exists();
    }

    public static function minimumIsMissing(): bool
    {
        return app(ReturnSettings::class)->min_warranty_months === null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->label(__('admin.warranty.target'))->state(static fn (WarrantyPolicy $record): string => match (true) {
                    $record->product_id !== null => __('admin.warranty.targets.product').': '.($record->getAttribute('product_label') ?? '#'.$record->product_id),
                    $record->category_id !== null => __('admin.warranty.targets.category').': '.($record->getAttribute('category_label') ?? '#'.$record->category_id),
                    default => __('admin.warranty.targets.option').': '.($record->getAttribute('option_label') ?? '#'.$record->option_id),
                })
                    ->searchable(query: static fn (Builder $query, string $search): Builder => self::whereSubjectNamed($query, $search)),
                TextColumn::make('component_key')->label(__('admin.warranty.component')),
                TextColumn::make('warranty_months')->label(__('admin.warranty.months'))->numeric(),
                IconColumn::make('is_active')->label(__('admin.warranty.active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => self::withSubjectLabels($query))
            ->defaultSort('id', 'desc')
            ->groups([Group::make('product_id')->label(__('admin.warranty.product'))->getTitleFromRecordUsing(static fn (WarrantyPolicy $record): string => $record->product_id === null ? (string) __('admin.warranty.targets.option') : (string) ($record->getAttribute('product_label') ?? '#'.$record->product_id))])
            ->filters([
                SelectFilter::make('target')->label(__('admin.warranty.target'))->options(static fn (): array => ['product' => (string) __('admin.warranty.targets.product'), 'option' => (string) __('admin.warranty.targets.option'), 'category' => (string) __('admin.warranty.targets.category')])
                    ->query(static function (Builder $query, array $data): Builder {
                        match ($data['value'] ?? null) {
                            'product' => $query->getQuery()->whereNotNull('warranty_policies.product_id'),
                            'option' => $query->getQuery()->whereNotNull('warranty_policies.option_id'),
                            'category' => $query->getQuery()->whereNotNull('warranty_policies.category_id'),
                            default => null,
                        };

                        return $query;
                    }),
                SelectFilter::make('component_key')->label(__('admin.warranty.component'))->options(EnumOptions::for(WarrantyComponent::class)),
                TernaryFilter::make('is_active')->label(__('admin.warranty.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarrantyPolicies::route('/'),
            'create' => CreateWarrantyPolicy::route('/create'),
            'edit' => EditWarrantyPolicy::route('/{record}/edit'),
            'uncovered' => ListUncoveredProducts::route('/uncovered'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.warranty_policy');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.warranty.title');
    }

    /**
     * @param  Builder<WarrantyPolicy>  $query
     * @return Builder<WarrantyPolicy>
     */
    private static function whereSubjectNamed(Builder $query, string $search): Builder
    {
        $like = '%'.$search.'%';
        $products = DB::table('product_translations')->select('product_id')->whereLike('name', $like);
        $options = DB::table('option_translations')->select('option_id')->whereLike('name', $like);
        $categories = DB::table('category_translations')->select('category_id')->whereLike('name', $like);

        return $query->where(static function (Builder $subject) use ($products, $options, $categories): void {
            $subject->getQuery()->whereIn('warranty_policies.product_id', $products)->orWhereIn('warranty_policies.option_id', $options)->orWhereIn('warranty_policies.category_id', $categories);
        });
    }

    /**
     * Adds the product and option names to the listing query so the table reads them from the rows instead of querying per row.
     *
     * @param  Builder<WarrantyPolicy>  $query
     * @return Builder<WarrantyPolicy>
     */
    private static function withSubjectLabels(Builder $query): Builder
    {
        $locale = app(Locales::class)->default()->code;

        return $query->addSelect([
            'product_label' => DB::table('product_translations')->select('name')->whereColumn('product_translations.product_id', 'warranty_policies.product_id')->where('locale', $locale)->limit(1),
            'category_label' => DB::table('category_translations')->select('name')->whereColumn('category_translations.category_id', 'warranty_policies.category_id')->where('locale', $locale)->limit(1),
            'option_label' => DB::table('options')->leftJoin('option_translations', static function ($join) use ($locale): void {
                $join->on('option_translations.option_id', '=', 'options.id')->where('option_translations.locale', $locale);
            })->selectRaw('COALESCE(option_translations.name, options.value_key)')->whereColumn('options.id', 'warranty_policies.option_id')->limit(1),
        ]);
    }
}
