<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos;

use App\Enums\PublicationStatus;
use App\Enums\VideoSourceKind;
use App\Filament\Resources\Videos\Pages\CreateVideo;
use App\Filament\Resources\Videos\Pages\EditVideo;
use App\Filament\Resources\Videos\Pages\ListVideos;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Models\Media;
use App\Models\Video;
use App\Models\VideoTranslation;
use App\Services\Localization\Locales;
use App\Services\Media\MediaPicker;
use App\Services\Video\VideoLinks;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The videos of the video page (docs/06-panels/blueprints/admin-videos.md, spec 110): a file of the media library or a provider address,
 * a cover, a length and the texts of every language. The record is saved by VideoEditor.
 */
final class VideoResource extends Resource
{
    #[\Override]
    protected static ?string $model = Video::class;

    #[\Override]
    protected static ?string $slug = 'video';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::split($schema, [
            FormLayout::card(__('video_admin.fields.source_kind'), [
                ToggleButtons::make('source_kind')->label(__('video_admin.fields.source_kind'))->inline()->required()->live()->default('library')
                    ->options(['library' => __('video_admin.fields.source_library'), 'link' => __('video_admin.fields.source_link')]),
                Select::make('media_id')->label(__('video_admin.fields.media'))->helperText(__('video_admin.fields.media_hint'))
                    ->searchable()->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->searchVideos($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->videoLabel($value))
                    ->visible(static fn (Get $get): bool => $get('source_kind') === 'library')->required(static fn (Get $get): bool => $get('source_kind') === 'library'),
                TextInput::make('source_url')->label(__('video_admin.fields.url'))->helperText(__('video_admin.fields.url_hint'))->url()->maxLength(500)
                    ->live(onBlur: true)->visible(static fn (Get $get): bool => $get('source_kind') === 'link')->required(static fn (Get $get): bool => $get('source_kind') === 'link')
                    ->hint(static function (Get $get): ?string {
                        $link = filled($get('source_url')) ? app(VideoLinks::class)->parse((string) $get('source_url')) : null;

                        return $link === null ? null : __('video_admin.fields.detected').': '.$link->source->getLabel();
                    }),
            ]),
            FormLayout::card(__('video_admin.fields.poster'), [
                Select::make('poster_media_id')->label(__('video_admin.fields.poster'))->helperText(__('video_admin.fields.poster_hint'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value)),
                TextInput::make('duration_seconds')->label(__('video_admin.fields.duration'))->integer()->minValue(1)->maxValue(86400),
            ]),
            TranslationTabs::card(static fn (string $prefix, string $code): array => [
                TextInput::make($prefix.'.title')->label(__('video_admin.fields.title_field'))->maxLength(160),
                Textarea::make($prefix.'.description')->label(__('video_admin.fields.description'))->rows(4)->maxLength(2000),
                Textarea::make($prefix.'.transcript')->label(__('video_admin.fields.transcript'))->helperText(__('video_admin.fields.transcript_hint'))->rows(8)->maxLength(30000),
            ], requiresMainName: true, mainFields: ['title']),
        ], [
            FormLayout::aside(__('form_layout.cards.status'), [
                Select::make('status')->label(__('video_admin.fields.status'))->options(PublicationStatus::class)->default(PublicationStatus::Draft->value)->required()->native(false),
                DateTimePicker::make('published_at')->label(__('video_admin.fields.published_at')),
                Toggle::make('is_featured')->label(__('video_admin.fields.featured'))->helperText(__('video_admin.fields.featured_hint')),
                TextInput::make('sort_order')->label(__('video_admin.fields.sort_order'))->integer()->minValue(0)->default(0),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $default = app(Locales::class)->default()->code;

        return $table
            ->columns([
                ImageColumn::make('cover')->label(__('video_admin.table.cover'))->state(static fn (Video $record): ?string => $record->poster instanceof Media ? $record->poster->getUrl('thumbnail') : null)->imageHeight(48),
                TextColumn::make('title')->label(__('video_admin.table.title'))->state(static function (Video $record) use ($default): string {
                    $text = $record->translation($default);

                    return $text instanceof VideoTranslation ? $text->title : '—';
                })->searchable(false)->wrap(),
                TextColumn::make('source')->label(__('video_admin.table.source'))->badge(),
                TextColumn::make('duration_seconds')->label(__('video_admin.table.duration'))->formatStateUsing(static fn (?int $state): string => $state === null ? '—' : intdiv($state, 60).':'.str_pad((string) ($state % 60), 2, '0', STR_PAD_LEFT)),
                TextColumn::make('status')->label(__('video_admin.fields.status'))->badge(),
                TextColumn::make('languages')->label(__('video_admin.table.languages'))->state(static fn (Video $record): string => $record->translations->pluck('locale')->sort()->implode(', ')),
                TextColumn::make('is_featured')->label(__('video_admin.fields.featured'))->formatStateUsing(static fn (bool $state): string => $state ? '★' : ''),
                TextColumn::make('sort_order')->label(__('video_admin.fields.sort_order'))->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['translations', 'poster']))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                SelectFilter::make('status')->label(__('video_admin.fields.status'))->options(PublicationStatus::class),
                SelectFilter::make('source')->label(__('video_admin.table.source'))->options(VideoSourceKind::class),
                TernaryFilter::make('is_featured')->label(__('video_admin.fields.featured')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')->label(__('video_admin.table.publish'))->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            foreach ($records as $video) {
                                assert($video instanceof Video);

                                if ($video->translations->isNotEmpty()) {
                                    $video->update(['status' => PublicationStatus::Published, 'published_at' => $video->published_at ?? now()]);
                                }
                            }
                        }),
                    BulkAction::make('archive')->label(__('video_admin.table.archive'))->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records): void {
                            foreach ($records as $video) {
                                assert($video instanceof Video);
                                $video->update(['status' => PublicationStatus::Archived]);
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVideos::route('/'),
            'create' => CreateVideo::route('/create'),
            'edit' => EditVideo::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('video_admin.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('video_admin.title');
    }

    /**
     * The state the edit form starts from.
     *
     * @return array<string, mixed>
     */
    public static function stateOf(Video $video): array
    {
        $translations = [];

        foreach ($video->translations as $translation) {
            $translations[$translation->locale] = $translation->only(['title', 'description', 'transcript']);
        }

        return [
            'source_kind' => $video->source === VideoSourceKind::Library ? 'library' : 'link', 'media_id' => $video->media_id, 'source_url' => $video->source_url,
            'poster_media_id' => $video->poster_media_id, 'duration_seconds' => $video->duration_seconds, 'status' => $video->status->value,
            'published_at' => $video->published_at, 'is_featured' => $video->is_featured, 'sort_order' => $video->sort_order, 'translations' => $translations,
        ];
    }
}
