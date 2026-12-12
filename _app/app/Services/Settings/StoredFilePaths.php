<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Closure;
use Illuminate\Support\Arr;

/**
 * A settings page has no model record, so Filament finds no "original" file path for an upload field and would refuse every file
 * already stored (`tampered_file_path`), even when nothing was changed. The paths the setting holds right now are the originals:
 * a path outside them still has to come from a fresh upload.
 */
final class StoredFilePaths
{
    /**
     * @return Closure(string): bool
     */
    public static function allow(mixed $stored): Closure
    {
        $paths = array_values(array_filter(Arr::wrap($stored), is_string(...)));

        return static fn (string $file): bool => in_array($file, $paths, true);
    }
}
