<?php

declare(strict_types=1);

namespace App\Filament\Resources\CorporatePages;

use App\Enums\CorporatePageKey;
use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\CorporatePages\Pages\EditCorporatePage;
use App\Filament\Resources\CorporatePages\Pages\ListCorporatePages;
use App\Filament\Resources\CorporatePages\RelationManagers\GalleryGroupsRelationManager;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Page;
use App\Services\Content\PageReferences;
use App\Services\Legal\LegalGroupMembers;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The corporate hub and its pages (about, references, gallery, sustainability, child safety, dealership, bank accounts), edited like CMS
 * pages in every active language (docs/06-panels/blueprints/admin-corporate-page.md, spec 090). The set of pages is fixed: none is created
 * or deleted here. Text, address, status and SEO are saved by PageEditor.
 */
final class CorporatePageResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'corporate';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            Callout::make(__('admin.corporate.bank_hint'))->info()->columnSpanFull()
                ->visible(static fn (?Page $record): bool => $record?->corporate?->corporate_key === CorporatePageKey::BankAccounts),
            Callout::make(__('admin.corporate.dealer_hint_title'))->info()->columnSpanFull()->description(__('admin.corporate.dealer_hint'))
                ->visible(static fn (?Page $record): bool => $record?->corporate?->corporate_key === CorporatePageKey::Dealership),
            ContentBlocksTabs::card('admin.pages', 'summary'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the parent of every corporate page, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_CORPORATE_HUB),
                PublicationScheduleFields::publishAt(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.corporate.kinds.'.$state)),
                TextColumn::make('corporate_key')->label(__('admin.corporate.page'))->state(static fn (Page $record): ?string => $record->corporate?->corporate_key->getLabel())->placeholder('—'),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('ready')->label(__('admin.pages.ready_languages'))->state(static fn (Page $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * Only the hub and the corporate pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // A page a legal group takes in (Child Safety) is edited under Settings › Legal (ChildSafetyPageResource, ADR-0827).
        return $query->with(['translations', 'panelSlugs', 'corporate'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::CORPORATE_KINDS)
            ->whereNotIn($query->getModel()->qualifyColumn('id'), LegalGroupMembers::idsOf(LegalGroupMembers::pageKeys()));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getRelations(): array
    {
        return [GalleryGroupsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCorporatePages::route('/'),
            'edit' => EditCorporatePage::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.corporate');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.corporate.title');
    }
}
