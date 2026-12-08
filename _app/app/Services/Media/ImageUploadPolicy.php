<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Settings\SecuritySettings;

/**
 * What a picture uploaded to the public media library must satisfy (content-media.md ICR-36, ICR-39): the real type is one of the
 * allowed image types, the pixel count is bounded and the name says something. One place, read by every upload field and service.
 */
final readonly class ImageUploadPolicy
{
    /** @var list<string> the image types the library can process; the setting may only narrow this list */
    private const array SUPPORTED = ['image/jpeg', 'image/png', 'image/webp'];

    /** Camera, messenger and screenshot default names, bare numbers and hashes say nothing about the picture (ICR-39). */
    private const string MEANINGLESS = '/^(?:(?:img|image|dsc|dscf|dscn|pxl|photo|pict?|screenshot|scan|whatsapp[- ]image|resim|foto|ekran[- ]goruntusu)(?:[-_ ]?(?:\d|at\b).*)?|\d[\d\-_ ().]*|[0-9a-f]{8,}(?:-[0-9a-f]{4,})*|untitled|adsiz)$/i';

    public function __construct(private SecuritySettings $settings) {}

    /**
     * @return list<string>
     */
    public function acceptedMimes(): array
    {
        $configured = $this->settings->allowed_upload_mimes;

        return is_array($configured) && $configured !== [] ? array_values(array_intersect(self::SUPPORTED, $configured)) : self::SUPPORTED;
    }

    public function acceptsContents(string $path): bool
    {
        return in_array((string) new \finfo(FILEINFO_MIME_TYPE)->file($path), $this->acceptedMimes(), true);
    }

    /**
     * The size is read from the header, so a picture too large to decode is refused before anything allocates memory for it.
     */
    public function withinPixelLimit(string $path): bool
    {
        $size = @getimagesize($path);

        return $size !== false && config()->integer('uploads.image_max_pixels') >= $size[0] * $size[1];
    }

    public function isMeaninglessName(string $baseName): bool
    {
        return preg_match(self::MEANINGLESS, trim($baseName)) === 1;
    }
}
