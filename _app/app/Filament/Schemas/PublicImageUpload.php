<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Rules\PublicImage;
use App\Services\Media\ImageUploadPolicy;
use App\Settings\SecuritySettings;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

/**
 * The limits every public picture upload of the panel shares: allowed types from the security settings, size and pixel limit.
 */
final class PublicImageUpload
{
    /**
     * @template TField of FileUpload
     *
     * @param  TField  $field
     * @return TField
     */
    public static function apply(FileUpload $field): FileUpload
    {
        // A picture handed straight to the media library is stored on the media disk (served at /media), not on Filament's private
        // default disk; a plain staging field keeps its own disk.
        if ($field instanceof SpatieMediaLibraryFileUpload) {
            $field->disk(config()->string('media-library.disk_name'));
        }

        return $field->image()
            ->acceptedFileTypes(static fn (): array => app(ImageUploadPolicy::class)->acceptedMimes())
            ->maxSize(static fn (): int => app(SecuritySettings::class)->uploadFieldLimitKilobytes())
            ->nestedRecursiveRules([app(PublicImage::class)]);
    }
}
