<?php

declare(strict_types=1);

namespace App\Services\Operations;

use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Finds traces of an old brand name or domain in source files (brand-migration.md section 9, BRM-02, AC-HC-01).
 * Matching is case-insensitive; settings defaults and language files are the places brand values may live.
 */
final readonly class BrandTraceScanner
{
    /**
     * @param  list<string>  $terms  old brand names and domains
     * @param  list<string>  $roots  directories relative to `$basePath`
     * @param  list<string>  $extensions  file name suffixes to inspect
     * @param  list<string>  $allowedPrefixes  relative path prefixes where brand values are allowed
     * @return list<string> "relative/path:line (term)" per match
     */
    public function scan(string $basePath, array $terms, array $roots, array $extensions, array $allowedPrefixes): array
    {
        $terms = array_values(array_filter($terms, static fn (string $term): bool => $term !== ''));

        if ($terms === []) {
            return [];
        }

        $pattern = '/'.implode('|', array_map(static fn (string $term): string => preg_quote($term, '/'), $terms)).'/iu';
        $matches = [];

        foreach ($roots as $root) {
            $directory = $basePath.'/'.$root;

            if (! is_dir($directory)) {
                continue;
            }

            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
                $relative = ltrim(substr($file->getPathname(), strlen($basePath)), '/');

                if (! $file->isFile() || ! $this->hasExtension($relative, $extensions) || $this->isAllowed($relative, $allowedPrefixes)) {
                    continue;
                }

                foreach (file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [] as $index => $line) {
                    if (preg_match($pattern, $line, $found) === 1) {
                        $matches[] = $relative.':'.($index + 1).' ('.$found[0].')';
                    }
                }
            }
        }

        sort($matches);

        return $matches;
    }

    /**
     * Stored content that still spells an old brand: a product's own brand and typed SEO titles do not follow the brand setting
     * (TD-127, TD-130). LIKE ignores case in the default collations.
     *
     * @param  list<string>  $terms  old brand names and domains
     * @return list<string> "table.column#id (term)" per match
     */
    public function scanDatabase(array $terms): array
    {
        $matches = [];

        foreach (array_filter($terms, static fn (string $term): bool => $term !== '') as $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

            foreach (['products' => ['brand'], 'seo_metadata' => ['meta_title', 'og_title']] as $table => $columns) {
                foreach ($columns as $column) {
                    $ids = DB::table($table)->whereRaw($column.' LIKE ? ESCAPE ?', [$like, '\\'])->pluck('id');

                    foreach ($ids as $id) {
                        $matches[] = $table.'.'.$column.'#'.$id.' ('.$term.')';
                    }
                }
            }
        }

        sort($matches);

        return $matches;
    }

    /**
     * @param  list<string>  $extensions
     */
    private function hasExtension(string $path, array $extensions): bool
    {
        return array_any($extensions, fn (string $extension): bool => str_ends_with($path, $extension));
    }

    /**
     * @param  list<string>  $prefixes
     */
    private function isAllowed(string $path, array $prefixes): bool
    {
        return array_any($prefixes, fn (string $prefix): bool => str_starts_with($path, $prefix));
    }
}
