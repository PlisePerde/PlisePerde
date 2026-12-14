<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts;

use App\Enums\PublicationStatus;
use App\Filament\Concerns\AddressesRecordsBySlug;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Schemas\ContentBlocksState;
use App\Filament\Schemas\ContentBlocksTabs;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicationScheduleFields;
use App\Filament\Schemas\PublicImageUpload;
use App\Filament\Schemas\RelatedLinksSection;
use App\Filament\Schemas\SeoSection;
use App\Filament\Support\DiscardDraftAction;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\Post;
use App\Services\Content\AuthorProfiles;
use App\Services\Content\BlogCategoryAssignments;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\PostEditor;
use App\Services\Localization\Locales;
use App\Services\Media\SeoFileName;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Blog posts with one tab per active language, built like the CMS pages (docs/06-panels/blueprints/admin-page.md): the post,
 * its texts and its addresses are saved together by PostEditor; the shared tabs and block types live in ContentBlocksTabs.
 */
final class PostResource extends Resource
{
    use AddressesRecordsBySlug;

    #[\Override]
    protected static ?string $model = Post::class;

    #[\Override]
    protected static ?string $slug = 'post';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            ContentBlocksTabs::card('admin.posts', 'excerpt'),
            SeoSection::faqSection(),
            RelatedLinksSection::make(),
            SeoSection::make()->columnSpanFull(),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('admin_common.status'))->required()->default('draft')->live()->options(EnumOptions::for(PublicationStatus::class)),
                PublicationScheduleFields::publishAt(),
                DateTimePicker::make('published_at')->label(__('content_schedule.published_at'))->helperText(__('content_schedule.published_at_hint'))->seconds(false),
            ]),
            FormLayout::aside(__('form_layout.cards.details'), [
                PublicImageUpload::apply(SpatieMediaLibraryFileUpload::make('cover')->label(__('admin.posts.cover'))->collection(Post::COVER_COLLECTION))
                    ->getUploadedFileNameForStorageUsing(static fn (TemporaryUploadedFile $file, Get $get): string => app(SeoFileName::class)->make((string) $get('translations.'.app(Locales::class)->default()->code.'.title'), $file->guessExtension() ?? 'webp')),
                Select::make('primary_category_id')->label(__('admin.posts.primary_category'))->helperText(__('admin.posts.primary_category_hint'))->searchable()->placeholder(__('admin.posts.no_category'))->options(static fn (): array => app(BlogCategoryPages::class)->choices()),
                Select::make('category_ids')->label(__('admin.posts.categories'))->helperText(__('admin.posts.categories_hint'))->multiple()->searchable()->options(static fn (): array => app(BlogCategoryPages::class)->choices()),
                Select::make('author_user_id')->label(__('content_schedule.author'))->searchable()->options(static fn (): array => app(AuthorProfiles::class)->candidates())->default(static fn (): int|string|null => Auth::id()),
                Toggle::make('is_cornerstone')->label(__('admin.posts.cornerstone')),
                Toggle::make('significant_change')->label(__('admin.posts.significant_change'))->helperText(__('admin.posts.significant_change_hint'))->default(false)->visibleOn('edit'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('admin.posts.title_field'))->state(static fn (Post $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas('translations', static fn (Builder $translations): Builder => $translations->whereLike('title', '%'.addcslashes($search, '%_\\').'%'))),
                PublicationScheduleFields::statusColumn(),
                TextColumn::make('author.name')->label(__('content_schedule.author'))->placeholder('—'),
                TextColumn::make('published_at')->label(__('content_schedule.published_at'))->dateTime()->placeholder('—')->sortable(),
                TextColumn::make('ready')->label(__('admin.posts.ready_languages'))->state(static fn (Post $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                MissingLanguagesColumn::make(),
                TextColumn::make('updated_at')->label(__('admin.posts.updated'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PublicationStatus::class)),
                TernaryFilter::make('is_cornerstone')->label(__('admin.posts.cornerstone')),
                Filter::make('stale')->label(static fn (): string => (string) __('order_ops.content.stale', ['months' => config()->integer('content_checks.stale_after_months')]))->toggle()
                    ->query(static fn (Builder $query): Builder => $query->tap(static fn (Builder $posts) => $posts->getQuery()->where('posts.is_cornerstone', true)->where('posts.updated_at', '<', now()->subMonths(config()->integer('content_checks.stale_after_months'))))),
            ])
            ->recordActions([EditAction::make(), DiscardDraftAction::make()]);
    }

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['translations', 'author', 'panelSlugs']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.post');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.posts.title');
    }

    /**
     * The state the edit form starts from: the texts, blocks and addresses of every language.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Post $post): array
    {
        return ['is_cornerstone' => $post->is_cornerstone, 'status' => $post->status->value, 'publish_at' => $post->publish_at?->toDateTimeString(), 'published_at' => $post->published_at?->toDateTimeString(), 'author_user_id' => $post->author_user_id, ...self::categoryState($post), 'translations' => ContentBlocksState::of($post, $post->translations, 'excerpt')];
    }

    /**
     * The categories of a post for the form: every category it belongs to and the primary one.
     *
     * @return array{category_ids: list<int>, primary_category_id: int|null}
     */
    private static function categoryState(Post $post): array
    {
        $assigned = app(BlogCategoryAssignments::class)->of($post);

        return ['category_ids' => $assigned['ids'], 'primary_category_id' => $assigned['primary']];
    }
}
