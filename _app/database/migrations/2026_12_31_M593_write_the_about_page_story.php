<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The story of the About page (ADR-0854), in every language: who the brand is, what it cares about and how a visitor can check it.
 * The old text ended with a "contact us" heading and the contact block; the page now closes with its own visit band, so both go.
 * Its pictures are the library's own, found by file name; one that is missing is left out.
 * Facts (founding year, figures, data sheet, promises) are not in this text: the page reads them live.
 */
return new class extends Migration
{
    public function up(): void
    {
        $stories = json_decode((string) file_get_contents(database_path('seeders/data/about-story.json')), true, 512, JSON_THROW_ON_ERROR);
        $pageIds = DB::table('slugs')->where('locale', 'tr')->where('slug', 'hakkimizda')->pluck('page_id');

        $names = array_values(array_unique(array_filter(array_column(array_merge(...array_values($stories)), 'picture'))));
        $pictures = DB::table('media')->whereIn('file_name', $names)->whereNull('trashed_at')->pluck('id', 'file_name')->all();

        foreach (DB::table('page_translations')->whereIn('page_id', $pageIds)->get(['id', 'locale', 'content_blocks']) as $row) {
            $blocks = $stories[$row->locale] ?? null;

            if (! is_array($blocks)) {
                continue;
            }

            $document = ['v' => 1, 'blocks' => $this->withPictures($blocks, $pictures)];
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, int>  $pictures
     * @return list<array<string, mixed>>
     */
    private function withPictures(array $blocks, array $pictures): array
    {
        $filled = [];

        foreach ($blocks as $block) {
            $name = $block['picture'] ?? null;
            unset($block['picture']);

            if ($name === null) {
                $filled[] = $block;
            } elseif (isset($pictures[$name])) {
                $filled[] = $block + ['media_id' => (int) $pictures[$name]];
            }
        }

        return $filled;
    }

    /** Forward only: the text is edited in the page screen. */
    public function down(): void {}
};
