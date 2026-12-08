<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups\RelationManagers;

use App\Enums\PricingStrategy;
use App\Exceptions\Customers\GroupPriceException;
use App\Filament\Resources\CustomerGroups\GroupPriceImportAction;
use App\Filament\Resources\CustomerGroups\RuleValidity;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\MissingPrerequisite;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Services\Customers\GroupPrices;
use App\Services\Localization\Locales;
use App\Services\Pricing\PriceEntry;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The group price list (B2B-06…09): the group's base price for a product or one variant, in the product's own price form.
 * Products without an entry keep the retail price; an entry replaces the retail base and no percentage rule is added on top.
 */
final class PricesRelationManager extends RelationManager
{
    private const int SEARCH_LIMIT = 50;

    #[\Override]
    protected static string $relationship = 'prices';

    /** @var array<int, PricingStrategy|null> */
    private array $strategies = [];

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.groups.prices');
    }

    public function form(Schema $schema): Schema
    {
        $locked = static fn (?CustomerGroupPrice $record): bool => $record instanceof CustomerGroupPrice;

        return $schema->components([
            MissingPrerequisite::product()->visible(static fn (): bool => ! MissingPrerequisite::hasProduct()),
            Select::make('product_id')->label(__('admin.groups.product'))->required()->searchable()->live()->getSearchResultsUsing(fn (string $search): array => $this->productNames($search))->getOptionLabelUsing(fn (mixed $value): ?string => $this->productLabel((int) $value))->disabled($locked)->dehydrated(static fn (?CustomerGroupPrice $record): bool => ! $record instanceof CustomerGroupPrice),
            Select::make('product_variant_id')->label(__('admin.groups.variant'))->helperText(__('admin.groups.variant_hint'))->searchable()->options(static fn (Get $get): array => $get('product_id') === null ? [] : DB::table('product_variants')->where('product_id', (int) $get('product_id'))->orderBy('sort_order')->pluck('sku_key', 'id')->all())->disabled($locked)->dehydrated(static fn (?CustomerGroupPrice $record): bool => ! $record instanceof CustomerGroupPrice),
            MinorUnitInput::make('price_minor')->label(__('admin.groups.price'))->helperText(static fn (): string => __('admin.groups.price_hint').' '.app(PriceEntry::class)->hint())->visible(fn (Get $get): bool => $this->strategy($get) !== PricingStrategy::Matrix)->required(fn (Get $get): bool => $this->strategy($get) !== PricingStrategy::Matrix),
            Select::make('price_matrix_id')->label(__('admin.groups.matrix'))->visible(fn (Get $get): bool => $this->strategy($get) === PricingStrategy::Matrix)->required(fn (Get $get): bool => $this->strategy($get) === PricingStrategy::Matrix)
                ->options(static fn (Get $get): array => DB::table('price_matrices')->where('product_id', (int) $get('product_id'))->where('status', 'active')->orderBy('name')->pluck('name', 'id')->all()),
            DateTimePicker::make('valid_from')->label(__('admin.coupons.starts')),
            DateTimePicker::make('valid_until')->label(__('admin.coupons.ends'))->after('valid_from'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.group_price.one'))
            ->pluralModelLabel((string) __('model_labels.relation.group_price.many'))
            ->recordTitleAttribute('scope_key')
            // The product, variant and matrix names come with the rows in the same query, so the list costs the same however many prices it has.
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'product_name' => DB::table('product_translations')->select('name')->whereColumn('product_translations.product_id', 'customer_group_prices.product_id')->where('locale', app(Locales::class)->default()->code)->limit(1),
                'variant_sku' => DB::table('product_variants')->select('sku_key')->whereColumn('product_variants.id', 'customer_group_prices.product_variant_id')->limit(1),
                'matrix_name' => DB::table('price_matrices')->select('name')->whereColumn('price_matrices.id', 'customer_group_prices.price_matrix_id')->limit(1),
            ]))
            ->columns([
                TextColumn::make('product_name')->label(__('admin.groups.product'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereIn('customer_group_prices.product_id', DB::table('product_translations')->select('product_id')->whereLike('name', '%'.$search.'%'))),
                TextColumn::make('variant_sku')->label(__('admin.groups.variant'))->placeholder(__('admin.groups.all_variants')),
                TextColumn::make('price')->label(__('admin.groups.price'))->state(static fn (CustomerGroupPrice $record): string => $record->price_minor === null ? (string) $record->getAttribute('matrix_name') : MinorUnitInput::format($record->price_minor)),
                ...RuleValidity::columns(),
            ])
            ->filters([RuleValidity::filter()])
            ->defaultSort('id')
            ->headerActions([
                GroupPriceImportAction::make(fn (): CustomerGroup => $this->group()),
                CreateAction::make()->using(fn (array $data): Model => $this->run(fn (): CustomerGroupPrice => app(GroupPrices::class)->create($this->group(), $data))),
            ])
            ->recordActions([
                EditAction::make()->using(fn (Model $record, array $data): Model => $this->run(function () use ($record, $data): CustomerGroupPrice {
                    assert($record instanceof CustomerGroupPrice);

                    return app(GroupPrices::class)->update($record, $data);
                })),
                DeleteAction::make()->using(static function (Model $record): void {
                    assert($record instanceof CustomerGroupPrice);
                    app(GroupPrices::class)->delete($record);
                }),
            ]);
    }

    /**
     * @param  callable(): CustomerGroupPrice  $step
     */
    private function run(callable $step): CustomerGroupPrice
    {
        try {
            return $step();
        } catch (GroupPriceException $exception) {
            throw ValidationException::withMessages(['mountedActions.0.data.'.$exception->field => $exception->userMessage()]);
        }
    }

    private function strategy(Get $get): ?PricingStrategy
    {
        $productId = $get('product_id');

        if ($productId === null || $productId === '') {
            return null;
        }

        // One lookup per product and request: the form asks for the strategy once per field that depends on it.
        return $this->strategies[(int) $productId] ??= Product::query()->whereKey((int) $productId)->first()?->pricing_strategy;
    }

    private function group(): CustomerGroup
    {
        $owner = $this->getOwnerRecord();
        assert($owner instanceof CustomerGroup);

        return $owner;
    }

    /**
     * @return array<int, string>
     */
    private function productNames(string $search): array
    {
        return $this->sellableProducts()->where('product_translations.name', 'like', '%'.addcslashes($search, '\\%_').'%')->orderBy('product_translations.name')->limit(self::SEARCH_LIMIT)->pluck('product_translations.name', 'products.id')->all();
    }

    private function productLabel(int $productId): ?string
    {
        $name = $this->sellableProducts()->where('products.id', $productId)->value('product_translations.name');

        return is_string($name) ? $name : null;
    }

    private function sellableProducts(): \Illuminate\Database\Query\Builder
    {
        $locale = app(Locales::class)->default()->code;

        return DB::table('products')->join('product_translations', 'product_translations.product_id', '=', 'products.id')->where('product_translations.locale', $locale)->whereNotIn('products.type', ['service', 'fabric_sample']);
    }
}
