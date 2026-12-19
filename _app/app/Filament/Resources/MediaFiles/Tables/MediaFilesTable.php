<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Tables;

use App\Filament\Resources\MediaFiles\Actions\MediaBulkActions;
use App\Filament\Resources\MediaFiles\Actions\MediaRecordActions;
use App\Filament\Resources\MediaFiles\Actions\MediaTextAction;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadAction;
use App\Filament\Resources\MediaFiles\Pages\ListMediaFiles;
use App\Models\Media;
use App\Models\MediaLibraryItem;
use App\Services\Localization\Locales;
use App\Services\Media\MediaFolders;
use App\Services\Media\MediaTags;
use App\Services\Media\MediaUsage;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;

/**
 * The library list (T-2.1.09.c): thumbnail, folder path, language, size, usage count and a missing-alt flag; filters for folder,
 * language, bin and unused files. The bin is hidden by default so a file in it is never mistaken for a live one.
 */
final class MediaFilesTable
{
    private const string NO_FOLDER = 'none';

    private const string COMMON = 'common';

    public static function configure(Table $table): Table
    {
        $folders = app(MediaFolders::class);

        return $table
            ->modifyQueryUsing(static function (Builder $query, Table $table): Builder {
                /** @var Builder<Media> $query */
                return app(MediaUsage::class)->withRegisteredCount(self::inOpenFolder($query->with('model'), $table));
            })
            ->defaultSort('created_at', 'desc')
            // An empty library and a filter that hides every file are different situations and say so.
            ->emptyStateHeading(static fn (Table $table): string => __('media_library.'.self::emptyKey($table)))
            ->emptyStateDescription(static fn (Table $table): string => __('media_library.'.self::emptyKey($table).'_description'))
            // Grid: each file is one card, so many pictures are scanned and Shift-selected at a glance; list: one row per file (ICR-43).
            ->contentGrid(static fn (Table $table): ?array => self::isList($table) ? null : ['md' => 2, 'xl' => 4])
            ->columns(self::isList($table) ? self::listColumns($folders) : [Stack::make(self::cardColumns($folders))->space(2)])
            ->filters([
                SelectFilter::make('folder_id')->label(__('media_library.folder'))->options(static fn (): array => [self::NO_FOLDER => __('media_library.no_folder')] + app(MediaFolders::class)->options())
                    ->query(static function (Builder $query, array $data): Builder {
                        match ($data['value'] ?? null) {
                            null, '' => null,
                            self::NO_FOLDER => $query->whereNull($query->getModel()->qualifyColumn('folder_id')),
                            default => $query->where($query->getModel()->qualifyColumn('folder_id'), (int) $data['value']),
                        };

                        return $query;
                    }),
                SelectFilter::make('locale')->label(__('media_library.locale'))->options(static fn (): array => [self::COMMON => __('media_library.all_locales')] + MediaUploadAction::locales())
                    ->query(static function (Builder $query, array $data): Builder {
                        match ($data['value'] ?? null) {
                            null, '' => null,
                            self::COMMON => $query->whereNull($query->getModel()->qualifyColumn('locale')),
                            default => $query->where($query->getModel()->qualifyColumn('locale'), (string) $data['value']),
                        };

                        return $query;
                    }),
                SelectFilter::make('tag')->label(__('media_admin.tags'))->options(static fn (): array => app(MediaTags::class)->options())
                    ->query(static function (Builder $query, array $data): Builder {
                        if (is_numeric($data['value'] ?? null)) {
                            $query->whereHas('tags', static fn (Builder $tags): Builder => $tags->whereKey((int) $data['value']));
                        }

                        return $query;
                    }),
                TernaryFilter::make('archived')->label(__('media_admin.archive_filter'))->placeholder(__('media_admin.not_archived'))->trueLabel(__('media_admin.archived'))->falseLabel(__('media_admin.not_archived'))->default(false)
                    ->queries(true: static fn (Builder $query): Builder => $query->whereNotNull('archived_at'), false: static fn (Builder $query): Builder => $query->whereNull('archived_at'), blank: static fn (Builder $query): Builder => $query),
                TernaryFilter::make('trashed')->label(__('media_library.filter_trash'))->placeholder(__('media_library.live_files'))->trueLabel(__('media_library.bin'))->falseLabel(__('media_library.live_files'))->default(false)
                    ->queries(true: static fn (Builder $query): Builder => $query->whereNotNull('trashed_at'), false: static fn (Builder $query): Builder => $query->whereNull('trashed_at'), blank: static fn (Builder $query): Builder => $query),
                SelectFilter::make('missing_alt')->label(__('order_ops.media.missing_alt'))->options(static fn (): array => MediaUploadAction::locales())
                    ->query(static function (Builder $query, array $data): Builder {
                        $locale = $data['value'] ?? null;

                        if (is_string($locale) && in_array($locale, app(Locales::class)->codes(), true)) {
                            $query->where($query->getModel()->qualifyColumn('mime_type'), 'like', 'image/%')
                                ->where(static fn (Builder $alt) => $alt->tap(static fn (Builder $missing) => $missing->getQuery()->whereNull('custom_properties->alt->'.$locale)->orWhere('custom_properties->alt->'.$locale, '')));
                        }

                        return $query;
                    }),
                Filter::make('unused')->label(__('media_library.unused'))->toggle()
                    ->query(static function (Builder $query): Builder {
                        $query->where($query->getModel()->qualifyColumn('model_type'), MediaLibraryItem::class)->whereNotExists(static fn ($sub) => $sub->selectRaw('1')->from('media_usages')->whereColumn('media_usages.media_id', 'media.id'));

                        return $query;
                    }),
            ])
            ->recordActions([MediaDetails::action(), MediaTextAction::make(), MediaRecordActions::group()])
            ->toolbarActions(MediaBulkActions::all());
    }

    /**
     * Inside a folder only its files show; at the top only the files without a folder, unless the editor searches or filters,
     * which looks through all of them.
     *
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    private static function inOpenFolder(Builder $query, Table $table): Builder
    {
        $page = $table->getLivewire();

        if (! $page instanceof ListMediaFiles || $page->isSearchingEverywhere()) {
            return $query;
        }

        $query->getQuery()->where($query->getModel()->qualifyColumn('folder_id'), $page->folderId);

        return $query;
    }

    private static function emptyKey(Table $table): string
    {
        $page = $table->getLivewire();

        return match (true) {
            ! Media::query()->exists() => 'empty',
            ! $page instanceof ListMediaFiles || $page->isSearchingEverywhere() => 'empty_filtered',
            $page->folderId === null => 'empty_root',
            default => 'empty_folder',
        };
    }

    private static function isList(Table $table): bool
    {
        $livewire = $table->getLivewire();

        return $livewire instanceof ListMediaFiles && $livewire->libraryView === ListMediaFiles::LIST;
    }

    /**
     * @return list<Column|Split>
     */
    private static function cardColumns(MediaFolders $folders): array
    {
        return [
            self::thumbnail()->imageHeight('10rem'),
            self::fileName(),
            self::folder($folders)->prefix(__('media_library.folder').': ')->color('gray'),
            Split::make([
                self::localeBadge()->grow(false),
                self::fileSize()->color('gray'),
            ]),
            self::uses()->prefix(__('media_library.uses').': '),
            self::altFlag(),
            self::moment('trashed_at', 'trashed')->placeholder('')->color('danger'),
            self::moment('created_at', 'uploaded_at')->color('gray'),
        ];
    }

    /**
     * @return list<Column>
     */
    private static function listColumns(MediaFolders $folders): array
    {
        return [
            self::thumbnail()->imageHeight('3rem'),
            self::fileName(),
            self::folder($folders),
            self::localeBadge(),
            self::fileSize(),
            self::uses()->label(__('media_library.uses')),
            self::altFlag()->label(__('media_library.alt_missing')),
            self::moment('created_at', 'uploaded_at'),
        ];
    }

    private static function thumbnail(): ImageColumn
    {
        // ImageColumn treats anything that is not an absolute URL as a path on a disk and drops it, so the relative media URL is made absolute.
        return ImageColumn::make('thumbnail')->label('')->state(static function (Media $record): ?string {
            // A video shows the cover picture that was taken from it (spec 110).
            $source = $record->isVideo() && $record->videoPosterId() !== null ? Media::query()->find($record->videoPosterId()) : $record;

            return $source instanceof Media && $source->hasGeneratedConversion('thumbnail') ? url($source->getUrl('thumbnail')) : null;
        })->square();
    }

    private static function fileName(): TextColumn
    {
        return TextColumn::make('file_name')->label(__('media_library.file'))->wrap()
            // The words people remember are often in the alternative text or the title, not in the file name (CB-05).
            ->searchable(query: static fn (Builder $query, string $search): Builder => self::whereWords($query, $search));
    }

    private static function folder(MediaFolders $folders): TextColumn
    {
        return TextColumn::make('folder')->label(__('media_library.folder'))->state(static fn (Media $record): string => $folders->path($record->folder_id) ?? '—');
    }

    private static function localeBadge(): TextColumn
    {
        return TextColumn::make('locale')->label(__('media_library.locale'))->placeholder(__('media_library.all_locales'))->badge();
    }

    private static function fileSize(): TextColumn
    {
        return TextColumn::make('size')->label(__('media_library.size'))->state(static fn (Media $record): string => (string) Number::fileSize($record->size))->sortable();
    }

    private static function uses(): TextColumn
    {
        return TextColumn::make('uses')->state(static fn (Media $record): int => app(MediaUsage::class)->count($record));
    }

    private static function altFlag(): IconColumn
    {
        return IconColumn::make('alt_missing')->label('')->boolean()->trueIcon(Heroicon::OutlinedExclamationTriangle)->falseIcon('')->trueColor('warning')
            ->tooltip(static fn (Media $record): string => (string) __('order_ops.media.missing_count', ['count' => count(self::languagesWithoutAlt($record))]))
            ->state(static fn (Media $record): bool => self::languagesWithoutAlt($record) !== []);
    }

    /**
     * @param  Builder<Media>  $query
     * @return Builder<Media>
     */
    private static function whereWords(Builder $query, string $search): Builder
    {
        $term = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(static function (Builder $any) use ($term): void {
            $any->getQuery()->whereLike('file_name', $term)->orWhereLike('name', $term);

            foreach (app(Locales::class)->codes() as $code) {
                $any->getQuery()->orWhereLike('custom_properties->alt->'.$code, $term)->orWhereLike('custom_properties->title->'.$code, $term);
            }

            $any->orWhereHas('tags', static fn (Builder $tags) => $tags->getQuery()->whereLike('name', $term));
        });
    }

    /**
     * @return list<string> active languages without an alternative text; a file that is not a picture needs none
     */
    private static function languagesWithoutAlt(Media $media): array
    {
        if (! str_starts_with((string) $media->mime_type, 'image/')) {
            return [];
        }

        $texts = (array) $media->getCustomProperty('alt');

        return array_values(array_filter(app(Locales::class)->codes(), static fn (string $code): bool => trim((string) ($texts[$code] ?? '')) === ''));
    }

    private static function moment(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)->label(__('media_library.'.$label))->dateTime()->sortable();
    }
}
