<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page's about section (ADR-0853, owner's decision 19.12.2026): the brand's words, read from
 * `database/seeders/data/home-about.json` (Turkish first, the other languages translated from it), added to the block list of every language
 * below the blog shelf. The facts beside the words (founding year, address, hours, telephone) come from the settings. A language that already
 * has an about block, or has no block list, is left alone. Nothing to undo: the section is edited and removed in the home page screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('home_key', 'home')->first(['id']);
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/home-about.json')), true, 512, JSON_THROW_ON_ERROR);

        if ($page === null || ! is_array($texts)) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $page->id)->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document) && is_array($document['blocks'] ?? null) ? $document['blocks'] : null;
            $text = $texts[$row->locale] ?? null;

            if ($blocks === null || ! is_array($text) || array_any($blocks, static fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === 'about')) {
                continue;
            }

            $at = array_find_key($blocks, static fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === 'blog');
            $about = ['type' => 'about', 'title' => $text['title'], 'subtitle' => $text['subtitle'], 'text' => $text['text']];
            array_splice($blocks, $at === null ? count($blocks) : $at + 1, 0, [$about]);
            $document['blocks'] = $blocks;

            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the section is edited in the home page screen. */
    public function down(): void {}
};
