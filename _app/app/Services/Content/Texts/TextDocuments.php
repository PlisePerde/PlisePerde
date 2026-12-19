<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Services\Content\PageBlocks;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reads the versioned content texts (`database/seeders/data/content/`) and turns their short block notation into stored blocks:
 * "## " and "### " are headings, `['table', columns, rows]` a table, `['contact']` the contact block, every other string a
 * paragraph. `{link:post:…}`, `{link:cms:…}` (both by Turkish address) and `{link:page:…}` (store page key) become the address
 * of the language the text is written in.
 */
final readonly class TextDocuments
{
    private const string SOURCE_LOCALE = 'tr';

    public function __construct(private ContentUrl $urls, private StorePages $pages) {}

    public function directory(): string
    {
        return database_path('seeders/data/content');
    }

    /**
     * @return array<mixed>
     */
    public function load(string $file): array
    {
        $path = $this->directory().'/'.$file.'.php';
        $data = is_file($path) ? require $path : null;

        return is_array($data) ? $data : throw new RuntimeException('Content text file is missing: '.$path);
    }

    /**
     * @return array<string, array<mixed>> Turkish address => file content, of every file in a sub folder
     */
    public function folder(string $folder): array
    {
        $files = [];

        foreach (glob($this->directory().'/'.$folder.'/*.php') ?: [] as $path) {
            $name = basename($path, '.php');
            $files[$name] = $this->load($folder.'/'.$name);
        }

        return $files;
    }

    /**
     * @param  array<int|string, mixed>  $notation
     * @return list<array<string, mixed>> the blocks as they are stored
     */
    public function blocks(array $notation, string $locale): array
    {
        $blocks = [];

        foreach ($notation as $entry) {
            $blocks[] = match (true) {
                is_array($entry) && ($entry[0] ?? null) === 'table' => ['type' => 'table', 'columns' => $entry[1], 'rows' => $entry[2], 'caption' => $entry[3] ?? null],
                is_array($entry) && ($entry[0] ?? null) === 'contact' => ['type' => 'contact'],
                is_string($entry) && str_starts_with($entry, '### ') => ['type' => 'heading', 'level' => 3, 'text' => substr($entry, 4)],
                is_string($entry) && str_starts_with($entry, '## ') => ['type' => 'heading', 'level' => 2, 'text' => substr($entry, 3)],
                is_string($entry) => ['type' => 'paragraph', 'text' => $this->links($entry, $locale)],
                default => throw new RuntimeException('Unknown block notation.'),
            };
        }

        return PageBlocks::document($blocks)['blocks'];
    }

    /**
     * The address of a store page, or of a post or page found by its Turkish address, in one language.
     */
    public function address(string $kind, string $key, string $locale): string
    {
        if ($kind === 'page') {
            return $this->pages->path($key, $locale);
        }

        $column = $kind === 'post' ? 'post_id' : 'page_id';
        $id = DB::table('slugs')->where('locale', self::SOURCE_LOCALE)->where('slug', $key)->value($column);
        $slug = $id === null ? null : DB::table('slugs')->where($column, $id)->where('locale', $locale)->value('slug');

        return is_string($slug) ? $this->urls->path($slug, $locale) : throw MissingAddress::of($kind, $key, $locale);
    }

    private function links(string $text, string $locale): string
    {
        return (string) preg_replace_callback('/\{link:(post|cms|page):([a-z0-9.\-]+)\}/', fn (array $match): string => $this->address($match[1], $match[2], $locale), $text);
    }
}
