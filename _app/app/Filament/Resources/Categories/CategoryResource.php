<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Contracts\TranslatedResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Categories\RelationManagers\ProductOrderRelationManager;
use App\Filament\Resources\Categories\Schemas\CategoryForm;
use App\Filament\Resources\Categories\Tables\CategoriesTable;
use App\Models\Category;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Category tree with five-language texts and root-level slugs (docs/06-panels/blueprints/admin-catalog.md).
 */
final class CategoryResource extends Resource implements TranslatedResource
{
    use AddressesRecordsBySlug;

    #[Override]
    protected static ?string $model = Category::class;

    #[Override]
    protected static ?string $slug = 'category';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    /**
     * A category row is never deleted, not even an empty one; it is archived through its status (SCT-10).
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    /**
     * @return Builder<Category>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return Category::query()->with(['translations', 'parent.translations', 'panelSlugs'])->withCount(['products', 'children', 'products as published_products_count' => static fn (Builder $products): Builder => $products->whereIn('products.status', [PublicationStatus::Published->value])]);
    }

    public static function getRelations(): array
    {
        return [ProductOrderRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.catalog.categories');
    }

    /**
     * @return list<string>
     */
    public static function translatedFields(): array
    {
        return ['name', 'tile_title', 'header_title', 'description', 'lower_text'];
    }

    /**
     * @return array<string, string> source field => folded column
     */
    public static function foldedFields(): array
    {
        return [];
    }

    public static function hasSlugs(): bool
    {
        return true;
    }
}
