<?php

declare(strict_types=1);

namespace App\Services\Uploads;

/**
 * A staff form hands back the path of the file it just stored. The path travels through the browser, so before it is read or
 * deleted it must be a plain file name inside the upload directory that form writes to (RB-001, RB-002, RD-T1-022).
 */
final readonly class TemporaryUploadPath
{
    /**
     * Aborts with 422 for anything that is not `<directory>/<file name>`; returns the checked path.
     */
    public static function within(mixed $path, string $directory): string
    {
        $valid = is_string($path)
            && preg_match('#^'.preg_quote(trim($directory, '/'), '#').'/[A-Za-z0-9][A-Za-z0-9._-]*$#', $path) === 1
            && ! str_contains($path, '..');

        abort_unless($valid, 422);

        return (string) $path;
    }
}
