<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups;

use App\Filament\Contracts\TranslatedResource;
use App\Filament\Resources\OptionGroups\Pages\CreateOptionGroup;
use App\Filament\Resources\OptionGroups\Pages\EditOptionGroup;
use App\Filament\Resources\OptionGroups\Pages\ListOptionGroups;
use App\Filament\Resources\OptionGroups\RelationManagers\OptionsRelationManager;
use App\Filament\Resources\OptionGroups\Schemas\OptionGroupForm;
use App\Filament\Resources\OptionGroups\Tables\OptionGroupsTable;
use App\Models\OptionGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Global option groups and their values (docs/06-panels/blueprints/admin-catalog.md).
 */
final class OptionGroupResource extends Resource implements TranslatedResource
{
    #[Override]
    protected static ?string $model = OptionGroup::class;

    #[Override]
    protected static ?string $slug = 'option-group';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function form(Schema $schema): Schema
    {
        return OptionGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OptionGroupsTable::configure($table);
    }

    /**
     * @return Builder<OptionGroup>
     */
    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return OptionGroup::query()->with('translations')->withCount('options');
    }

    public static function getRelations(): array
    {
        return [OptionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOptionGroups::route('/'),
            'create' => CreateOptionGroup::route('/create'),
            'edit' => EditOptionGroup::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.option_group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.catalog.option_groups');
    }

    /**
     * @return list<string>
     */
    public static function translatedFields(): array
    {
        return ['name', 'help_text'];
    }

    /**
     * @return array<string, string>
     */
    public static function foldedFields(): array
    {
        return [];
    }

    public static function hasSlugs(): bool
    {
        return false;
    }
}
