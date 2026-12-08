<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\PublicImageUpload;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\AuditedToggleColumn;
use App\Models\Banner;
use App\Rules\BannerLinkOpens;
use App\Services\Content\BannerClicks;
use App\Services\Content\BannerState;
use App\Services\Content\FileBlocks;
use App\Services\Localization\Locales;
use App\Services\Media\SeoFileName;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Campaign areas of the home page, one text and image per language (docs/06-panels/blueprints/admin-banner.md). The texts and the
 * schedule are saved by BannerEditor; the images go to the media library.
 */
final class BannerResource extends Resource
{
    /** The window of the press count shown in the list. */
    private const int CLICK_DAYS = 30;

    #[\Override]
    protected static ?string $model = Banner::class;

    #[\Override]
    protected static ?string $slug = 'banner';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            TranslationTabs::card(static fn (string $prefix, string $code): array => [
                TextInput::make($prefix.'.eyebrow')->label(__('home_content.admin.banner.eyebrow'))->maxLength(80),
                TextInput::make($prefix.'.title')->label(__('home_content.admin.banner.title_field'))->maxLength(160),
                Textarea::make($prefix.'.body')->label(__('home_content.admin.banner.body'))->rows(3)->maxLength(600),
                // A button needs both its words and its address: half a pair would silently not be shown (BQ-04).
                TextInput::make($prefix.'.primary_label')->label(__('home_content.admin.banner.primary_label'))->maxLength(60)->required(static fn (Get $get): bool => filled($get($prefix.'.primary_url'))),
                TextInput::make($prefix.'.primary_url')->label(__('home_content.admin.banner.primary_url'))->maxLength(2048)->required(static fn (Get $get): bool => filled($get($prefix.'.primary_label')))->rule(new BannerLinkOpens($code))->helperText(__('home_content.admin.banner.link_help')),
                // A button needs both its words and its address: half a pair would silently not be shown (BQ-04).
                TextInput::make($prefix.'.secondary_label')->label(__('home_content.admin.banner.secondary_label'))->maxLength(60)->required(static fn (Get $get): bool => filled($get($prefix.'.secondary_url'))),
                TextInput::make($prefix.'.secondary_url')->label(__('home_content.admin.banner.secondary_url'))->maxLength(2048)->required(static fn (Get $get): bool => filled($get($prefix.'.secondary_label')))->rule(new BannerLinkOpens($code)),
                TextInput::make($prefix.'.image_alt')->label(__('home_content.admin.banner.image_alt'))->maxLength(160),
                self::upload(Banner::collectionFor($code), __('home_content.admin.banner.locale_image'), $code),
                Toggle::make($prefix.'.is_ready')->label(__('home_content.admin.banner.ready')),
            ], requiresMainName: true, mainFields: ['title']),
            FormLayout::card(__('form_layout.cards.images'), [
                self::upload(Banner::SHARED_IMAGE, __('home_content.admin.banner.shared_image'), app(Locales::class)->default()->code)->columnSpanFull(),
                FileUpload::make('video_path')->label(__('home_content.admin.banner.video'))->helperText(__('home_content.admin.banner.video_hint'))
                    ->disk('public')->directory(FileBlocks::FOLDER)->visibility('public')->acceptedFileTypes(['video/mp4', 'video/webm'])
                    ->maxSize(config()->integer('uploads.content_video_max_kilobytes'))->columnSpanFull(),
            ]),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Toggle::make('is_active')->label(__('home_content.admin.banner.active'))->default(true),
                Select::make('placement_key')->label(__('panel_columns.banner_placement'))->options(self::placements())->default(Banner::HOME_CAMPAIGN)->disabled()->dehydrated(false),
                TextInput::make('sort_order')->label(__('home_content.admin.banner.sort_order'))->integer()->minValue(0)->default(0),
            ]),
            FormLayout::aside(__('form_layout.cards.schedule'), [
                DateTimePicker::make('starts_at')->label(__('home_content.admin.banner.starts_at')),
                DateTimePicker::make('ends_at')->label(__('home_content.admin.banner.ends_at'))->after('starts_at'),
            ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private static function placements(): array
    {
        return [Banner::HOME_CAMPAIGN => (string) __('panel_columns.banner_placements.'.Banner::HOME_CAMPAIGN)];
    }

    private static function upload(string $collection, string $label, string $nameLocale): SpatieMediaLibraryFileUpload
    {
        return PublicImageUpload::apply(SpatieMediaLibraryFileUpload::make('upload_'.$collection)->label($label)->collection($collection))
            ->getUploadedFileNameForStorageUsing(static fn (TemporaryUploadedFile $file): string => app(SeoFileName::class)->make('kampanya-'.$collection, $file->guessExtension() ?? 'webp', $nameLocale));
    }

    public static function table(Table $table): Table
    {
        $publication = app(BannerState::class);

        return $table
            ->columns([
                TextColumn::make('title')->label(__('home_content.admin.banner.title_field'))->state(static fn (Banner $record): string => (string) ($record->translation(app(Locales::class)->default()->code)->title ?? $record->translations->first()->title ?? '—')),
                TextColumn::make('placement_key')->label(__('panel_columns.banner_placement'))->formatStateUsing(static fn (string $state): string => self::placements()[$state] ?? $state),
                SpatieMediaLibraryImageColumn::make('image')->label(__('admin_list_filters.image'))->collection(Banner::SHARED_IMAGE)->conversion('thumbnail'),
                AuditedToggleColumn::make('is_active', __('home_content.admin.banner.active'), 'content', 'banner_toggled'),
                TextColumn::make('clicks')->label(__('panel_columns.banner_clicks'))->numeric()->state(static fn (Banner $record): int => app(BannerClicks::class)->lastDays($record->id, self::CLICK_DAYS)),
                TextColumn::make('starts_at')->label(__('home_content.admin.banner.starts_at'))->dateTime()->placeholder('—')->sortable(),
                TextColumn::make('ends_at')->label(__('home_content.admin.banner.ends_at'))->dateTime()->placeholder('—')->sortable(),
                TextColumn::make('ready')->label(__('home_content.admin.banner.ready_languages'))->state(static fn (Banner $record): string => $record->translations->where('is_ready', true)->pluck('locale')->sort()->implode(', ') ?: '—'),
                TextColumn::make('sort_order')->label(__('home_content.admin.banner.sort_order'))->sortable(),
                TextColumn::make('publication')->label(__('order_ops.content.publication'))->listWithLineBreaks()->placeholder(__('order_ops.content.no_ready_language'))
                    ->state(static fn (Banner $record): array => array_map(static fn (string $locale, string $stateKey): string => $locale.': '.__('order_ops.content.states.'.$stateKey), array_keys($states = $publication->of($record)), $states)),
            ])
            ->description(__('order_ops.content.one_campaign'))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['translations', 'media']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label(__('home_content.admin.banner.active')),
            ])
            ->recordActions([EditAction::make(), BannerPreviewAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBanners::route('/'),
            'create' => CreateBanner::route('/create'),
            'edit' => EditBanner::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.banner');
    }

    public static function getPluralModelLabel(): string
    {
        return __('home_content.admin.banner.title');
    }

    /**
     * The state the edit form starts from: the schedule and the texts of every language.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Banner $banner): array
    {
        $translations = [];

        foreach ($banner->translations as $translation) {
            $translations[$translation->locale] = $translation->only(['eyebrow', 'title', 'body', 'primary_label', 'primary_url', 'secondary_label', 'secondary_url', 'image_alt', 'is_ready']);
        }

        return ['placement_key' => $banner->placement_key, 'is_active' => $banner->is_active, 'sort_order' => $banner->sort_order, 'video_path' => $banner->video_path, 'starts_at' => $banner->starts_at, 'ends_at' => $banner->ends_at, 'translations' => $translations];
    }
}
