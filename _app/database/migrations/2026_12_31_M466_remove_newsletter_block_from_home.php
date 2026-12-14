<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sign-up form lives in the footer of every page (13.12.2026), so the home page no longer carries a block for it: the stored
 * "newsletter" blocks of the home page leave its content. Nothing to undo: an editor can still change the footer form in the settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = DB::table('pages')->where('kind', Page::KIND_HOME)->value('id');

        if ($home === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $home)->get(['id', 'content_blocks']) as $translation) {
            $document = json_decode((string) $translation->content_blocks, true);

            if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                continue;
            }

            // The stored document is edited as it is: only the "newsletter" blocks leave it, every other block keeps its stored shape.
            $kept = array_values(array_filter($document['blocks'], static fn (mixed $block): bool => ! is_array($block) || ($block['type'] ?? null) !== 'newsletter'));

            if (count($kept) !== count($document['blocks'])) {
                $document['blocks'] = $kept;
                DB::table('page_translations')->where('id', $translation->id)->update(['content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
