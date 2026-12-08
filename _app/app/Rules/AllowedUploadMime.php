<?php

declare(strict_types=1);

namespace App\Rules;

use App\Settings\SecuritySettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * `security.allowed_upload_mimes` on the panel upload fields (SEC-50). A field keeps its own accepted types; a filled setting
 * narrows the file types it governs (those of config uploads.extensions: pictures, PDF, spreadsheet package). Other types a
 * field takes for its own purpose (CSV import, service video) are outside the setting, as are all files while it is empty.
 */
final class AllowedUploadMime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $allowed = app(SecuritySettings::class)->allowed_upload_mimes;

        if ($allowed === null || $allowed === [] || ! $value instanceof UploadedFile) {
            return;
        }

        /** @var array<string, list<string>> $map */
        $map = config('uploads.extensions');
        $mime = (string) $value->getMimeType();

        if (in_array($mime, array_merge(...array_values($map)), true) && ! in_array($mime, $allowed, true)) {
            $fail('validation.mimetypes')->translate(['values' => implode(', ', $allowed)]);
        }
    }
}
