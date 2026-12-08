<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\Products\ProductListActions;
use App\Filament\Resources\Products\ProductSiteLink;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\RowLookup;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Product;
use App\Services\Catalog\CategoryPaths;
use App\Services\Catalog\ProductTags;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Pricing\ProductListPrice;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('thumbnail')->label(__('order_ops.catalog.picture'))->collection(Product::GALLERY_COLLECTION)->limit(1)->imageHeight(40)
                    // A picture alone would be a row link without a name, so this cell is not clickable and the picture is named.
                    ->disabledClick()
                    ->extraImgAttributes(static fn (Product $record): array => ['alt' => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? '')]),
                TextColumn::make('name')
                    ->label(__('admin.catalog.name'))
                    ->state(static fn (Product $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? '—'))
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        // Folding drops punctuation, so a search of only symbols matches no name instead of every name.
                        $folded = app(TurkishText::class)->fold($search, self::locale());

                        // A stock code finds its product too.
                        return $query->where(static function (Builder $match) use ($folded, $search): void {
                            $match->getQuery()->whereIn('products.id', DB::table('product_variants')->select('product_id')->whereLike('sku_key', '%'.addcslashes($search, '%_\\').'%'));

                            if ($folded !== '') {
                                $match->orWhereExists(self::translations()->whereLike('product_translations.name_folded', '%'.$folded.'%'));
                            }
                        });
                    })
                    ->sortable(query: static function (Builder $query, string $direction): Builder {
                        $name = RowLookup::translated('product_translations', 'name_folded', 'product_id', 'products', 'id', self::locale());

                        return $direction === 'desc' ? $query->orderByDesc($name) : $query->orderBy($name);
                    }),
                TextColumn::make('type')->label(__('admin.catalog.type'))->badge(),
                TextColumn::make('status')->label(__('admin.catalog.status_label'))->badge(),
                TextColumn::make('starting_price')->label(__('price_table_default.starting_price'))->alignEnd()
                    ->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices'))
                    ->state(static fn (Product $record): string => app(ProductListPrice::class)->for($record, self::locale()) ?? (string) __('price_table_default.unpriced'))
                    ->color(static fn (string $state): string => $state === (string) __('price_table_default.unpriced') ? 'warning' : 'gray'),
                TextColumn::make('primary_category')->label(__('order_ops.catalog.main_category'))->placeholder('—')->toggleable()
                    ->state(static function (Product $record): ?string {
                        $id = $record->getAttribute('primary_category_id_value');

                        return $id === null ? null : app(CategoryPaths::class)->of((int) $id);
                    }),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('order_ops.catalog.updated'))->dateTime()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('media')->select('products.*')->addSelect([
                'primary_category_id_value' => DB::table('category_product')->select('category_id')->whereColumn('category_product.product_id', 'products.id')->where('is_primary', true)->limit(1),
            ]))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('type')->label(__('admin.catalog.type'))->options(EnumOptions::for(ProductType::class)),
                SelectFilter::make('status')->label(__('admin.catalog.status_label'))->options(EnumOptions::for(PublicationStatus::class)),
                SelectFilter::make('brand')->label(__('admin.bulk_price.brand'))->options(static fn (): array => DB::table('products')->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand', 'brand')->map(strval(...))->all()),
                SelectFilter::make('category')->label(__('admin.catalog.categories'))->searchable()->options(static fn (): array => app(CategoryPaths::class)->all())
                    ->query(static function (Builder $query, array $data): Builder {
                        if (filled($data['value'] ?? null)) {
                            $query->getQuery()->whereIn('products.id', DB::table('category_product')->select('product_id')->where('category_id', (int) $data['value']));
                        }

                        return $query;
                    }),
                SelectFilter::make('tag')->label(__('admin.bulk_price.tag'))->options(static fn (): array => app(ProductTags::class)->all())
                    ->query(static function (Builder $query, array $data): Builder {
                        if (filled($data['value'] ?? null)) {
                            $query->getQuery()->whereIn('products.id', DB::table('product_tags')->select('product_id')->where('tag', (string) $data['value']));
                        }

                        return $query;
                    }),
            ])
            ->recordActions([EditAction::make(), ActionGroup::make([ProductSiteLink::action(), ProductListActions::duplicate()])->label(__('order_ops.return_groups.row'))->button()->color('gray')])
            ->toolbarActions([BulkActionGroup::make(ProductListActions::statusChanges())]);
    }

    private static function locale(): string
    {
        return app(Locales::class)->default()->code;
    }

    private static function translations(): QueryBuilder
    {
        return DB::table('product_translations')->select(DB::raw('1'))->whereColumn('product_translations.product_id', 'products.id')->where('product_translations.locale', self::locale());
    }
}
