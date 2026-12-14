<?php

declare(strict_types=1);

namespace App\Filament\Resources\Comparisons;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Comparisons\Pages\CreateComparison;
use App\Filament\Resources\Comparisons\Pages\EditComparison;
use App\Filament\Resources\Comparisons\Pages\ListComparisons;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\RichBlockFields;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Page;
use App\Services\Content\PageReferences;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The comparisons hub and its comparison pages, edited like CMS pages with one tab per language
 * (docs/06-panels/blueprints/admin-comparison.md, spec 079). Both kinds are saved by PageEditor; the hub is created by the
 * seeder and stays the only one, so this screen only creates comparison pages.
 */
final class ComparisonResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'comparison';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            Callout::make(__('order_ops.content.unpublish_title'))->warning()->columnSpanFull()
                ->description(static fn (?Page $record): string => $record instanceof Page ? (string) __('order_ops.content.unpublish_effect', app(PageReferences::class)->of($record->id)) : '')
                ->visible(static fn (Get $get, ?Page $record): bool => $record instanceof Page && $record->status === PublicationStatus::Published && $get('status') !== PublicationStatus::Published->value),
            ContentBlocksTabs::card('admin.pages', 'summary'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('admin.comparisons.cover_card'), [
                RichBlockFields::mediaSelect('cover_media_id')->label(__('admin.comparisons.cover'))->helperText(__('admin.comparisons.cover_hint'))
                    ->visible(static fn (?Page $record): bool => $record?->kind !== Page::KIND_COMPARISON_HUB),
            ]),
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class))
                    // The hub is the parent of every comparison page, so it is never archived.
                    ->disableOptionWhen(static fn (string $value, ?Page $record): bool => $value === PublicationStatus::Archived->value && $record?->kind === Page::KIND_COMPARISON_HUB),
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
                TextColumn::make('kind')->label(__('admin.pages.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.comparisons.kinds.'.$state)),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('ready')->label(__('admin.pages.ready_languages'))->state(static fn (Page $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.pages.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id')
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * Only the hub and the comparison pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::COMPARISON_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComparisons::route('/'),
            'create' => CreateComparison::route('/create'),
            'edit' => EditComparison::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.comparison_item');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.comparisons.title');
    }

    /**
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        return PageResource::stateOf($page) + ['cover_media_id' => $page->cover_media_id];
    }
}
