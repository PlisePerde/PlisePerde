<?php

declare(strict_types=1);

namespace App\Rules;

use App\Settings\SecuritySettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Size, extension, real MIME type and SVG policy for every upload (SEC-50…52, GVN-11).
 */
final class SafeUpload implements ValidationRule
{
    private const string SVG_EXTENSION = 'svg';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('validation.file')->translate();

            return;
        }

        $settings = app(SecuritySettings::class);
        $extension = $this->extension($value);

        if ($extension === self::SVG_EXTENSION && ! $settings->svg_upload_enabled) {
            $fail('validation.mimes')->translate(['values' => $this->allowedExtensions()]);

            return;
        }

        // An empty setting never means "unlimited": the same config default the panel upload fields show applies (S4-020).
        $maxKilobytes = $settings->uploadFieldLimitKilobytes();

        if ($value->getSize() > $maxKilobytes * 1024) {
            $fail('validation.max.file')->translate(['max' => $maxKilobytes]);

            return;
        }

        if (! $this->mimeMatches($value, $extension, $settings)) {
            $fail('validation.mimes')->translate(['values' => $this->allowedExtensions()]);
        }
    }

    private function extension(UploadedFile $file): string
    {
        return strtr($file->getClientOriginalExtension(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    }

    private function mimeMatches(UploadedFile $file, string $extension, SecuritySettings $settings): bool
    {
        /** @var array<string, list<string>> $map */
        $map = config('uploads.extensions');

        if (! isset($map[$extension])) {
            return false;
        }

        $real = $file->getMimeType();
        $overridden = $settings->allowed_upload_mimes;
        $allowed = is_array($overridden) && $overridden !== [] ? array_intersect($map[$extension], $overridden) : $map[$extension];

        return is_string($real) && in_array($real, $allowed, true);
    }

    private function allowedExtensions(): string
    {
        return implode(', ', array_keys(config()->array('uploads.extensions')));
    }
}
