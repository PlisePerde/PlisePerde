<?php

declare(strict_types=1);

namespace App\Services\Routing;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The links written inside texts: page and post blocks, product and category descriptions (BL-01).
 */
final class ContentLinkScanner
{
    private const int CHUNK = 200;

    /** holder type => table, holder key column, text columns */
    private const array SOURCES = [
        'page' => ['page_translations', 'page_id', ['content_blocks']],
        'post' => ['post_translations', 'post_id', ['content_blocks']],
        'product' => ['product_translations', 'product_id', ['short_description', 'description']],
        'category' => ['category_translations', 'category_id', ['description']],
    ];

    /**
     * @return iterable<array{type: string, id: int, locale: string, link: string}>
     */
    public function links(): iterable
    {
        foreach (self::SOURCES as $type => [$table, $key, $columns]) {
            foreach (DB::table($table)->select(['id', $key, 'locale', ...$columns])->lazyById(self::CHUNK) as $row) {
                foreach ($this->linksOfRow($row, $columns) as $link) {
                    yield ['type' => $type, 'id' => (int) $row->{$key}, 'locale' => (string) $row->locale, 'link' => $link];
                }
            }
        }
    }

    /**
     * @param  list<string>  $columns
     * @return list<string>
     */
    private function linksOfRow(stdClass $row, array $columns): array
    {
        $links = [];

        foreach ($columns as $column) {
            $value = $row->{$column};

            if (! is_string($value) || $value === '') {
                continue;
            }

            $document = $column === 'content_blocks' ? json_decode($value, true) : null;
            $this->collect($links, is_array($document) ? $document : $value, '');
        }

        return array_values(array_unique($links));
    }

    /**
     * Anchors and Markdown links in any text, and whole values of fields that hold an address.
     *
     * @param  list<string>  $links
     */
    private function collect(array &$links, mixed $value, string $key): void
    {
        if (is_array($value)) {
            foreach ($value as $inner => $item) {
                $this->collect($links, $item, is_string($inner) ? $inner : $key);
            }

            return;
        }

        if (! is_string($value)) {
            return;
        }

        if (preg_match('/(url|link|href)$/', $key) === 1 && (str_starts_with($value, '/') || str_starts_with($value, 'http'))) {
            $links[] = $value;

            return;
        }

        if (preg_match_all('/href\s*=\s*["\']([^"\']+)["\']|\]\(((?:\/|https?:)[^)\s]+)\)/', $value, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $match) {
                $links[] = ($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? '');
            }
        }
    }
}
