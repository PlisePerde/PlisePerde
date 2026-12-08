<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Tables;

use App\Enums\PublicationStatus;
use App\Filament\Resources\Categories\CategorySiteLink;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Category;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\CategoryPaths;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Localization\Locales;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class CategoriesTable
{
    private const string ROOTS = 'root';

    private static function isEmptyOnline(Category $record): bool
    {
        return $record->status === PublicationStatus::Published && (int) $record->getAttribute('published_products_count') === 0;
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.catalog.name'))
                    ->state(static fn (Category $record): string => (string) ($record->translated('name', app(Locales::class)->default()->code) ?? '—'))
                    ->description(static fn (Category $record): ?string => $record->parent_id === null ? null : app(CategoryPaths::class)->of($record->id))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('name', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('parent')
                    ->label(__('admin.catalog.parent'))
                    ->state(static fn (Category $record): ?string => $record->parent instanceof Category ? (string) ($record->parent->translated('name', app(Locales::class)->default()->code) ?? '—') : null)
                    ->placeholder('—')
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('parent_id', $direction === 'desc' ? 'desc' : 'asc')),
                TextColumn::make('status')->label(__('admin.catalog.status_label'))->badge(),
                MissingLanguagesColumn::make(),
                TextColumn::make('products_count')->label(__('admin.catalog.products_count'))->sortable()
                    ->formatStateUsing(static fn (int $state, Category $record): string => (string) __('category_counts.published_of', ['published' => (int) $record->getAttribute('published_products_count'), 'total' => $state]))
                    // A published category without a single published product is an empty page in the shop.
                    ->badge()->color(static fn (Category $record): string => self::isEmptyOnline($record) ? 'warning' : 'gray')
                    ->description(static fn (Category $record): ?string => self::isEmptyOnline($record) ? (string) __('category_counts.empty_online') : null),
                TextColumn::make('children_count')->label(__('category_counts.children'))->numeric()->toggleable(),
                TextColumn::make('sort_order')->label(__('admin.catalog.sort_order'))->sortable(),
            ])
            ->defaultSort('sort_order')
            // Only siblings are dragged into order: reordering opens once a parent (or the roots) is chosen.
            ->reorderable('sort_order', static fn (HasTable $livewire): bool => filled($livewire->getTableFilterState('parent_id')['value'] ?? null))
            // The order is written with one query that no model observer sees, so the cached pages are renewed here (AF-06).
            ->afterReordering(static function (): void {
                app(CacheVersions::class)->bump(ListingCatalog::CACHE_GROUP);
                app(CacheVersions::class)->bump(CacheVersions::PAGE);
            })
            ->filters([
                SelectFilter::make('parent_id')->label(__('admin.catalog.parent'))
                    ->options(static fn (): array => [self::ROOTS => (string) __('order_ops.catalog.roots')] + self::parentFilterOptions())
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if ($value === self::ROOTS) {
                            $query->getQuery()->whereNull('categories.parent_id');
                        } elseif (filled($value)) {
                            $query->getQuery()->where('categories.parent_id', (int) $value);
                        }

                        return $query;
                    }),
                SelectFilter::make('status')->label(__('admin.catalog.status_label'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->recordActions([EditAction::make(), CategorySiteLink::action()]);
    }

    /**
     * Only categories that have children can be a parent, so the filter lists those and never the whole tree.
     *
     * @return array<int, string>
     */
    private static function parentFilterOptions(): array
    {
        $locale = app(Locales::class)->default()->code;

        return Category::query()->with('translations')->whereHas('children')->get()
            ->mapWithKeys(static fn (Category $category): array => [$category->id => (string) ($category->translated('name', $locale) ?? '#'.$category->id)])
            ->all();
    }
}
