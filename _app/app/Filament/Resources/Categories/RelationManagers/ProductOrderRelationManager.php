<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\RelationManagers;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Localization\Locales;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The order of the products inside one category, which the storefront's "recommended" sort follows (listing-filters.md §4).
 * Rows are only dragged here; a product is put into or taken out of a category on the product form.
 */
final class ProductOrderRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'products';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin_category_order.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.product'))
            ->pluralModelLabel((string) __('admin_category_order.title'))
            ->description((string) __('admin_category_order.description'))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('translations'))
            ->columns([
                TextColumn::make('name')->label(__('admin.catalog.name'))->state(static fn (Product $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? '#'.$record->id)),
                TextColumn::make('status')->label(__('admin.catalog.status_label'))->badge(),
            ])
            ->defaultSort(static fn (Builder $query): Builder => $query->orderBy('category_product.sort_order')->orderByRaw('products.catalog_sort_key is null')->orderBy('products.catalog_sort_key'))
            ->reorderable('sort_order')
            // The pivot is written with a query, which no model observer sees, so the cached pages are renewed here.
            ->afterReordering(static function (): void {
                app(CacheVersions::class)->bump(ListingCatalog::CACHE_GROUP);
                app(CacheVersions::class)->bump(CacheVersions::PAGE);
            });
    }

    /**
     * Ordering changes the category, so it needs the right to update it.
     */
    #[\Override]
    protected function canReorder(): bool
    {
        return CategoryResource::canEdit($this->getOwnerRecord()) && parent::canReorder();
    }
}
