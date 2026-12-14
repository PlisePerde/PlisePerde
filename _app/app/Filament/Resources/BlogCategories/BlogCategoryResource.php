<?php

declare(strict_types=1);

namespace App\Filament\Resources\BlogCategories;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\BlogCategories\Pages\CreateBlogCategory;
use App\Filament\Resources\BlogCategories\Pages\EditBlogCategory;
use App\Filament\Resources\BlogCategories\Pages\ListBlogCategories;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\BlogCategory;
use App\Models\Page;
use App\Services\Content\PageReferences;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
 * The blog categories, each a page edited like a CMS page in every active language (docs/06-panels/blueprints/admin-blog-category.md,
 * spec 093): the name is the title, the short description the summary, the introduction the text. The text, address, status and SEO are
 * saved by PageEditor; the category card beside them (its place among the categories) by BlogCategoryEditor.
 */
final class BlogCategoryResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Page::class;

    #[\Override]
    protected static ?string $slug = 'blog-category';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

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
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class)),
                PublicationScheduleFields::publishAt(),
            ]),
            FormLayout::aside(__('admin.blog_categories.card'), [
                TextInput::make('category.sort_order')->label(__('admin.blog_categories.sort_order'))->helperText(__('admin.blog_categories.sort_order_hint'))->integer()->minValue(0)->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.pages.title_field'))->state(static fn (Page $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                TextColumn::make('order')->label(__('admin.blog_categories.sort_order'))->state(static fn (Page $record): ?int => $record->blogCategory?->sort_order)->placeholder('—'),
                TextColumn::make('posts')->label(__('admin.blog_categories.posts'))->state(static fn (Page $record): int => $record->blogCategory instanceof BlogCategory ? $record->blogCategory->posts()->count() : 0),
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
     * Only the blog category pages; the CMS pages screen lists everything else.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return $query->with(['translations', 'panelSlugs', 'blogCategory'])->whereIn($query->getModel()->qualifyColumn('kind'), Page::BLOG_CATEGORY_KINDS);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBlogCategories::route('/'),
            'create' => CreateBlogCategory::route('/create'),
            'edit' => EditBlogCategory::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.blog_category');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.blog_categories.title');
    }

    /**
     * The form state of a blog category page: the page fields and the category card.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Page $page): array
    {
        $category = $page->blogCategory;

        return [
            ...PageResource::stateOf($page),
            'category' => $category instanceof BlogCategory ? ['sort_order' => $category->sort_order] : [],
        ];
    }
}
