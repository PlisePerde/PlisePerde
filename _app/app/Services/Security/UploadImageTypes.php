<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Settings\SecuritySettings;

/**
 * The picture types an upload field accepts: the image entries of the upload allow-list (`config/uploads.php`), narrowed by
 * `security.allowed_upload_mimes` when it is set. SafeUpload checks the same rule on the server (SEC-50).
 */
final readonly class UploadImageTypes
{
    public function __construct(private SecuritySettings $settings) {}

    /**
     * @return list<string>
     */
    public function extensions(): array
    {
        return array_keys($this->allowed());
    }

    /**
     * @return list<string>
     */
    public function mimes(): array
    {
        return array_values(array_unique(array_merge([], ...array_values($this->allowed()))));
    }

    /**
     * @return array<string, list<string>> extension => allowed image MIME types
     */
    private function allowed(): array
    {
        $override = $this->settings->allowed_upload_mimes;
        $allowed = [];

        /** @var array<string, list<string>> $map */
        $map = config('uploads.extensions');

        foreach ($map as $extension => $mimes) {
            $images = array_values(array_filter($mimes, static fn (string $mime): bool => str_starts_with($mime, 'image/') && (! is_array($override) || $override === [] || in_array($mime, $override, true))));

            if ($images !== []) {
                $allowed[$extension] = $images;
            }
        }

        return $allowed;
    }
}
