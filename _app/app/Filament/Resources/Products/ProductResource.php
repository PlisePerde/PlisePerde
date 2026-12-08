<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Actions\Catalog\SaveProduct;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Contracts\TranslatedResource;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\RelationManagers\DimensionLimitsRelationManager;
use App\Filament\Resources\Products\RelationManagers\OptionGroupsRelationManager;
use App\Filament\Resources\Products\RelationManagers\OptionRulesRelationManager;
use App\Filament\Resources\Products\RelationManagers\OptionValuesRelationManager;
use App\Filament\Resources\Products\RelationManagers\TaxOverridesRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Products\RelationManagers\ZoneExclusionsRelationManager;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * Products with five-language texts, slugs, size limits, variants and options (docs/06-panels/blueprints/admin-catalog.md).
 * Price fields are hidden without view_prices and read-only without edit_prices (ADM-13, ROL-02).
 */
final class ProductResource extends Resource implements TranslatedResource
{
    use AddressesRecordsBySlug;

    #[Override]
    protected static ?string $model = Product::class;

    #[Override]
    protected static ?string $slug = 'product';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    /**
     * @return Builder<Model>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['translations', 'panelSlugs']);
    }

    /**
     * The panel search finds a product by its name in the default language or by a variant's stock code (admin-map.md §1).
     *
     * @return list<string>
     */
    #[Override]
    public static function getGloballySearchableAttributes(): array
    {
        return ['translations.name_folded', 'variants.sku_key'];
    }

    /**
     * @param  Builder<Model>  $query
     */
    #[Override]
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $locale = app(Locales::class)->default()->code;
        $text = app(TurkishText::class);
        $term = addcslashes(trim($search), '%_\\');
        // Folding drops punctuation, so a search of only symbols matches no name instead of every name.
        $folded = $text->fold($search, $locale);
        // Stock codes are upper-case ASCII; the key column compares byte by byte on MySQL.
        $code = $text->upper($term, 'en');

        $query->where(static fn (Builder $query): Builder => $query
            ->whereIn('products.id', DB::table('product_translations')->select('product_id')->where('locale', $locale)->when($folded === '', static fn ($names) => $names->whereRaw('1 = 0'), static fn ($names) => $names->whereLike('name_folded', '%'.$folded.'%')))
            ->orWhereIn('products.id', DB::table('product_variants')->select('product_id')->whereLike('sku_key', '%'.$code.'%')));
    }

    #[Override]
    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record instanceof Product ? (string) ($record->translated('name', app(Locales::class)->default()->code) ?? '—') : '';
    }

    public static function getRelations(): array
    {
        return [VariantsRelationManager::class, OptionGroupsRelationManager::class, OptionValuesRelationManager::class, OptionRulesRelationManager::class, DimensionLimitsRelationManager::class, TaxOverridesRelationManager::class, ZoneExclusionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.product');
    }

    /**
     * The name lives in the translation table, so the record title is read from the default language (RP-008).
     */
    #[Override]
    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Product ? $record->translated('name', app(Locales::class)->default()->code) : null;
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.catalog.products');
    }

    /**
     * @return list<string>
     */
    public static function translatedFields(): array
    {
        return SaveProduct::TRANSLATED_FIELDS;
    }

    /**
     * @return array<string, string>
     */
    public static function foldedFields(): array
    {
        return SaveProduct::FOLDED_FIELDS;
    }

    public static function hasSlugs(): bool
    {
        return true;
    }
}
