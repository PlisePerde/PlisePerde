<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Actions;

use App\Exceptions\Media\MediaException;
use App\Filament\Schemas\PublicImageUpload;
use App\Services\Localization\Locales;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaFolders;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Many-file upload into the library (ICR-43): each file gets its own owner row, an SEO name and its uuid folder; folder and language
 * apply to the whole batch. Only images are accepted here, the same types the catalogue upload takes; `makeVideo()` takes the library's video types.
 */
final class MediaUploadAction
{
    private const string DISK = 'local';

    private const string TEMP_DIRECTORY = 'media-library/tmp';

    private const int VIDEO_BATCH = 5;

    public static function maxFiles(): int
    {
        return config()->integer('uploads.media_library_max_files');
    }

    public static function make(): Action
    {
        return Action::make('upload')
            ->label(__('media_library.upload'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->visible(static fn (): bool => MediaGuard::can('Create'))
            ->schema([
                PublicImageUpload::apply(FileUpload::make('files')->label(__('media_library.files'))->required()->multiple()->maxFiles(self::maxFiles())
                    ->disk(self::DISK)->directory(self::TEMP_DIRECTORY)->visibility('private')->storeFileNamesIn('original_names')),
                TextInput::make('base_name')->label(__('media_admin.base_name'))->helperText(__('media_admin.base_name_hint'))->maxLength(120),
                Select::make('folder_id')->label(__('media_library.folder'))->searchable()->options(static fn (): array => app(MediaFolders::class)->options()),
                Select::make('locale')->label(__('media_library.locale'))->helperText(__('media_library.locale_hint'))->options(static fn (): array => self::locales()),
            ])
            ->action(static fn (array $data) => self::handle($data));
    }

    /**
     * The video upload (spec 110): one to a few files at a time, mp4 or webm; a video without a chosen folder lands in the Video folder
     * and gets its cover and length when ffmpeg can read it.
     */
    public static function makeVideo(): Action
    {
        return Action::make('uploadVideo')
            ->label(__('media_library.upload_video'))
            ->icon(Heroicon::OutlinedFilm)
            ->visible(static fn (): bool => MediaGuard::can('Create'))
            ->schema([
                FileUpload::make('files')->label(__('media_library.video_files'))->helperText(__('media_library.video_files_hint', ['size' => number_format(config()->integer('uploads.library_video_max_kilobytes') / 1024, 0, ',', '.')]))->required()->multiple()->maxFiles(self::VIDEO_BATCH)
                    ->disk(self::DISK)->directory(self::TEMP_DIRECTORY)->visibility('private')->storeFileNamesIn('original_names')
                    ->acceptedFileTypes(array_values(array_unique(array_merge(...array_values(config()->array('uploads.library_video_extensions'))))))
                    ->maxSize(config()->integer('uploads.library_video_max_kilobytes')),
                TextInput::make('base_name')->label(__('media_admin.base_name'))->helperText(__('media_admin.base_name_hint'))->maxLength(120),
                Select::make('folder_id')->label(__('media_library.folder'))->searchable()->options(static fn (): array => app(MediaFolders::class)->options())->helperText(__('media_library.video_folder_hint')),
                Select::make('locale')->label(__('media_library.locale'))->helperText(__('media_library.locale_hint'))->options(static fn (): array => self::locales()),
            ])
            ->action(static fn (array $data) => self::handle($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function handle(array $data): void
    {
        MediaGuard::require('Create');
        $disk = Storage::disk(self::DISK);
        $userId = Auth::id();
        $stored = 0;
        $failed = 0;
        $refusals = [];
        $baseName = trim((string) ($data['base_name'] ?? ''));

        foreach ((array) ($data['files'] ?? []) as $path) {
            if (! is_string($path)) {
                continue;
            }

            try {
                $existing = app(LibraryUpload::class)->sameContent($disk->path($path));

                if ($existing !== null) {
                    Notification::make()->warning()->persistent()->title(__('order_ops.media.duplicate', ['file' => $existing->file_name]))->send();
                }

                app(LibraryUpload::class)->store($disk->path($path), is_int($userId) ? $userId : null, isset($data['folder_id']) ? (int) $data['folder_id'] : null, ($data['locale'] ?? null) ?: null, self::originalName($data, $path), $baseName === '' ? null : $baseName);
                $stored++;
            } catch (MediaException $exception) {
                $refusals[$exception->reason] = (string) __('media_admin.errors.'.$exception->reason);
                $failed++;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            } finally {
                $disk->delete($path);
            }
        }

        if ($stored > 0 || $failed === 0) {
            Notification::make()->success()->title(trans_choice('media_library.uploaded', $stored, ['count' => $stored]))->send();
        }

        if ($failed > 0) {
            Notification::make()->warning()->title(trans_choice('media_library.upload_failed', $failed, ['count' => $failed]))->body($refusals === [] ? null : implode(' ', $refusals))->send();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function originalName(array $data, string $path): ?string
    {
        $names = is_array($data['original_names'] ?? null) ? $data['original_names'] : [];
        $name = $names[$path] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * @return array<string, string> locale code => name
     */
    public static function locales(): array
    {
        return app(Locales::class)->active()->mapWithKeys(static fn ($locale): array => [$locale->code => $locale->name])->all();
    }
}
