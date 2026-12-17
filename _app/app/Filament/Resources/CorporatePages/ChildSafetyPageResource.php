<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages;

use App\Enums\CorporatePageKey;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\CorporatePages\Pages\EditChildSafetyPage;
use App\Filament\Resources\Pages\PageResource;
use App\Models\CorporatePage;
use App\Models\Page;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The Child Safety page under Settings › Legal (docs/06-panels/blueprints/admin-child-safety-page.md, ADR-0827). It is a member of the
 * policies group, so it is edited beside the legal documents and no longer on the Corporate screen; the form and the saving are the
 * corporate page's own. The menu entry opens its edit form at once: there is one page and no list.
 */
final class ChildSafetyPageResource extends Resource
{
    use AddressesRecordsBySlug {
        AddressesRecordsBySlug::getUrl as protected addressedUrl;
    }

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'child-safety';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function form(Schema $schema): Schema
    {
        return CorporatePageResource::form($schema);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([]);
    }

    /**
     * Only the Child Safety page.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'corporate'])->whereIn($query->getModel()->qualifyColumn('id'), CorporatePage::query()->where('corporate_key', CorporatePageKey::ChildSafety->value)->select('page_id'));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * The screen has no list, but its menu entry is the "index" of the screen: it is built from this page and `getUrl` sends it to the edit form.
     */
    public static function hasPage(string $page): bool
    {
        return $page === 'index' || parent::hasPage($page);
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditChildSafetyPage::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return CorporatePageKey::ChildSafety->getLabel();
    }

    public static function getModelLabel(): string
    {
        return CorporatePageKey::ChildSafety->getLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return CorporatePageKey::ChildSafety->getLabel();
    }

    /**
     * The page; null while the seeder has not created it.
     */
    public static function page(): ?Page
    {
        $page = self::getEloquentQuery()->first();

        return $page instanceof Page ? $page : null;
    }

    /**
     * The menu entry and every link to the screen go straight to the page's edit form; with no page yet they fall back to the Pages screen.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function getUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?Model $tenant = null, bool $shouldGuessMissingParameters = false, ?string $configuration = null): string
    {
        if ($name === null || $name === 'index') {
            $page = self::page();

            return $page instanceof Page
                ? self::addressedUrl('edit', ['record' => $page], $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration)
                : PageResource::getUrl('index', [], $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
        }

        return self::addressedUrl($name, $parameters, $isAbsolute, $panel, $tenant, $shouldGuessMissingParameters, $configuration);
    }
}
