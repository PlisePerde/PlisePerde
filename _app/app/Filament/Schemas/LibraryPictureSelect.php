<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Exceptions\Media\MediaException;
use App\Filament\Resources\MediaFiles\Actions\MediaGuard;
use App\Services\Media\ImageUploadPolicy;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaFolders;
use App\Services\Media\MediaPicker;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * A picture of the media library: chosen by search, or uploaded into the library's slider folder from the same field by staff who may add
 * media (the home page slider is its only user). The chosen file is checked on the server, whatever the browser sent.
 */
final class LibraryPictureSelect
{
    private const string DISK = 'local';

    private const string TEMP_DIRECTORY = 'media-library/tmp';

    private const int MAX_NAME = 120;

    public static function make(string $name): Select
    {
        return Select::make($name)->searchable()
            ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && (! is_numeric($value) || ! app(MediaPicker::class)->accepts((int) $value))) {
                    $fail(__('content_block_fields.media_invalid'));
                }
            })
            ->createOptionForm(static fn (): array => self::uploadFields())
            ->createOptionAction(static fn (Action $action): Action => $action
                ->modalHeading(__('home_slider.admin.upload.title'))
                ->authorize(static fn (): bool => MediaGuard::can('Create')))
            ->createOptionUsing(static fn (array $data): int => self::upload($data));
    }

    /**
     * @return list<FileUpload|TextInput>
     */
    private static function uploadFields(): array
    {
        return [
            PublicImageUpload::apply(FileUpload::make('file')->label(__('home_slider.admin.upload.file'))->required()
                ->disk(self::DISK)->directory(self::TEMP_DIRECTORY)->visibility('private')->storeFileNamesIn('original_name')),
            TextInput::make('name')->label(__('home_slider.admin.upload.name'))->helperText(__('home_slider.admin.upload.name_help'))->required()->maxLength(self::MAX_NAME)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || app(ImageUploadPolicy::class)->isMeaninglessName($value)) {
                        $fail(__('media_admin.errors.meaningless_name'));
                    }
                }),
        ];
    }

    /**
     * The same picture is not stored twice: its library record is chosen instead.
     *
     * @param  array<string, mixed>  $data
     */
    private static function upload(array $data): int
    {
        MediaGuard::require('Create');
        $disk = Storage::disk(self::DISK);
        $path = $data['file'] ?? null;

        if (! is_string($path) || ! str_starts_with($path, self::TEMP_DIRECTORY.'/') || ! $disk->exists($path)) {
            throw new Halt;
        }

        try {
            $library = app(LibraryUpload::class);
            $existing = $library->sameContent($disk->path($path));

            if ($existing !== null) {
                Notification::make()->warning()->title(__('home_slider.admin.upload.duplicate', ['file' => $existing->file_name]))->send();

                return (int) $existing->getKey();
            }

            $userId = Auth::id();
            $original = is_string($data['original_name'] ?? null) ? $data['original_name'] : null;

            $folderId = app(MediaFolders::class)->root(config()->string('uploads.slider_library_folder'))->id;

            return (int) $library->store($disk->path($path), is_int($userId) ? $userId : null, $folderId, originalName: $original, baseName: (string) ($data['name'] ?? ''))->getKey();
        } catch (MediaException $exception) {
            Notification::make()->danger()->title(__('media_admin.errors.'.$exception->reason))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        } catch (InvalidArgumentException) {
            // The library also refuses a file name ending it does not list, whatever the contents are.
            Notification::make()->danger()->title(__('media_admin.errors.type_refused'))->send();

            throw new Halt;
        } finally {
            $disk->delete($path);
        }
    }
}
