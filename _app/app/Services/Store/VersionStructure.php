<?php

declare(strict_types=1);

namespace App\Services\Store;

use RuntimeException;
use Symfony\Component\Finder\Finder;

/**
 * The fingerprint of what gives the storefront its look and structure (views, styles, routes). Lang files and content seeders are left
 * out on purpose: a change of wording alone is no release. The fingerprint of the last release lives in config/version_history.php; when
 * the two differ, a release record is due (or the change is acknowledged as no release with `version:check --stamp`).
 */
final readonly class VersionStructure
{
    private const array WATCHED = ['resources/views', 'resources/css', 'routes'];

    public function current(): string
    {
        $paths = [];

        foreach (self::WATCHED as $folder) {
            foreach (Finder::create()->files()->in(base_path($folder))->sortByName() as $file) {
                $paths[$file->getPathname()] = hash('xxh3', (string) file_get_contents($file->getPathname()));
            }
        }

        ksort($paths);

        return hash('xxh3', implode('|', array_map(fn (string $path, string $hash): string => str_replace(base_path(), '', $path).':'.$hash, array_keys($paths), $paths)));
    }

    public function recorded(): string
    {
        return trim((string) config('version_history.structure_hash'));
    }

    public function isCurrent(): bool
    {
        return hash_equals($this->recorded(), $this->current());
    }

    public function stamp(): string
    {
        $path = config_path('version_history.php');
        $hash = $this->current();
        $updated = preg_replace("/('structure_hash' => ')[^']*(')/", '${1}'.$hash.'${2}', (string) file_get_contents($path), 1, $count);

        if ($count !== 1 || $updated === null) {
            throw new RuntimeException('config/version_history.php has no structure_hash line to update.');
        }

        file_put_contents($path, $updated);
        config(['version_history.structure_hash' => $hash]);

        return $hash;
    }
}
