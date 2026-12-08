<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Models\Slug;

/**
 * What still stands between a language and the storefront (DIL-17, multilingual.md section 9): interface texts, the
 * per-language configuration tables and system page names that collide with content addresses of that language.
 */
final readonly class LocaleReadiness
{
    public function __construct(private LangAuditor $auditor) {}

    /**
     * @return list<string> human-readable problems; empty means the language may be switched on
     */
    public function problems(string $code): array
    {
        return [...$this->auditor->auditLanguage($code), ...$this->missingConfiguration($code), ...$this->slugCollisions($code)];
    }

    /**
     * @return list<string>
     */
    public function missingConfiguration(string $code): array
    {
        return array_map(static fn (array $gap): string => "config {$gap['table']}: no entry for {$code}.", $this->configurationGaps($code));
    }

    /**
     * @return list<array{table: string}> the per-language configuration tables without an entry
     */
    public function configurationGaps(string $code): array
    {
        $gaps = [];

        $paths = config()->array('localization.per_language_tables');

        if ($code !== config()->string('store_pages.default_locale')) {
            $paths = [...$paths, ...config()->array('localization.prefixed_language_tables')];
        }

        foreach ($paths as $path) {
            foreach ($this->tables((string) $path) as $name => $table) {
                if (! array_key_exists($code, $table)) {
                    $gaps[] = ['table' => (string) $name];
                }
            }
        }

        return $gaps;
    }

    /**
     * Table keys may hold dots (`cookie.preferences`), so only the fixed part of a path is read with dot notation.
     *
     * @return array<string, array<array-key, mixed>> concrete table name => table
     */
    private function tables(string $path): array
    {
        if (! str_contains($path, '.*')) {
            return [$path => config()->array($path)];
        }

        [$parent, $child] = explode('.*', $path, 2);
        $field = ltrim($child, '.');
        $tables = [];

        foreach (config()->array($parent) as $key => $entry) {
            $tables[$parent.'.'.$key.$child] = (array) ($field === '' ? $entry : ($entry[$field] ?? []));
        }

        return $tables;
    }

    /**
     * @return list<string>
     */
    private function slugCollisions(string $code): array
    {
        return array_map(static fn (string $slug): string => "content address /{$code}/{$slug}/ collides with a system page.", $this->collidingSlugs($code));
    }

    /**
     * @return list<string> content addresses of the language that a system page already uses
     */
    public function collidingSlugs(string $code): array
    {
        $system = [];

        foreach (config()->array('store_pages.pages') as $page) {
            $system[] = $page['slugs'][$code] ?? null;
        }

        foreach (config()->array('legal.pages') as $names) {
            $system[] = $names[$code] ?? null;
        }

        $taken = Slug::query()->where('locale', $code)->whereIn('slug', array_values(array_filter($system, is_string(...))))
            ->where(static fn ($query) => $query->whereNotNull('product_id')->orWhereNotNull('category_id')->orWhereNotNull('page_id')->orWhereNotNull('post_id'))
            ->orderBy('slug')->pluck('slug');

        return array_values(array_map(strval(...), $taken->all()));
    }
}
