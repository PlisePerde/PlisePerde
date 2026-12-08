<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\Security\ImageReencoder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Saves a brand picture staff upload (logo, mail logo, social picture, install icon). The picture is written again so camera
 * and editor metadata is gone (SEC-51). It keeps its own type instead of WebP because mail clients and install icons need
 * PNG/JPEG; a .ico tab icon carries no photo metadata and is stored as sent.
 */
final readonly class BrandFileStore
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function __construct(private ImageReencoder $images) {}

    public function store(TemporaryUploadedFile $file): string
    {
        $contents = (string) $file->get();
        $extension = Str::lower($file->getClientOriginalExtension());
        $mime = (string) new \finfo(FILEINFO_MIME_TYPE)->buffer($contents);

        if (isset(self::EXTENSIONS[$mime])) {
            $clean = $this->images->reencode($contents);
            $contents = $clean['contents'];
            $extension = self::EXTENSIONS[$clean['mime']];
        } elseif ($extension !== 'ico') {
            throw new InvalidArgumentException('Unsupported brand picture type.');
        }

        $path = config()->string('uploads.brand_directory').'/'.Str::ulid().'.'.$extension;
        $this->disk()->put($path, $contents, 'public');

        return $path;
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config()->string('pwa.disk'));
    }
}
