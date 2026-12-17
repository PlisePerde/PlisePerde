<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ADR-0824 (owner's decision 17.12.2026): three category pages carried too little text for their markup (Semrush "low text to HTML
 * ratio"). The sheer category gets its first lower text, the duette and plain categories one new section each, written to the owner's
 * writing rules (docs/01-rules/content-writing.md) in Turkish and, from it, in the four other languages. The texts are in
 * `database/seeders/data/category-guides/*.json`; a category is found by its Turkish address, because ids differ between databases.
 *
 * A whole text is written only into an empty lower text (or over the same text); a section is put in front of the heading named for
 * its language only while that heading appears once and the section is not there yet. An editor's own text is never overwritten and
 * a second run changes nothing. Nothing to undo.
 */
return new class extends Migration
{
    private const string DATA_FOLDER = 'seeders/data/category-guides';

    private const array FILES = ['tul-plise-perde', 'duet-plise-perde', 'duz-plise-perde'];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::FILES as $file) {
                /** @var array{mode: string, locales: array<string, mixed>} $definition */
                $definition = json_decode((string) file_get_contents(database_path(self::DATA_FOLDER.'/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
                $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', $file)->value('category_id');

                if (! is_int($categoryId)) {
                    continue;
                }

                foreach (DB::table('category_translations')->where('category_id', $categoryId)->get(['id', 'locale', 'lower_text']) as $row) {
                    $entry = $definition['locales'][$row->locale] ?? null;
                    $current = (string) $row->lower_text;
                    $written = RichText::store(is_array($entry) ? (string) $entry['html'] : $entry);
                    $text = match (true) {
                        $written === null => $current,
                        $definition['mode'] === 'fill' => $this->fill($current, $written),
                        $definition['mode'] === 'insert' && is_array($entry) => $this->insert($current, (string) $entry['before'], $written),
                        default => $current,
                    };

                    if ($text !== $current) {
                        DB::table('category_translations')->where('id', $row->id)->update(['lower_text' => $text]);
                    }
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function fill(string $current, string $text): string
    {
        return trim(strip_tags($current)) === '' ? $text : $current;
    }

    /**
     * The section goes in front of the heading once; its own first heading tells whether it is there already.
     */
    private function insert(string $current, string $before, string $section): string
    {
        $firstHeading = preg_match('/<h2>.*?<\/h2>/su', $section, $match) === 1 ? $match[0] : $section;

        if (substr_count($current, $before) !== 1 || str_contains($current, $firstHeading)) {
            return $current;
        }

        return str_replace($before, $section."\n".$before, $current);
    }

    public function down(): void {}
};
