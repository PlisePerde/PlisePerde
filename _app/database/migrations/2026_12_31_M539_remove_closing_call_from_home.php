<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The closing call ("Başlayın" with its button) leaves the home page (user request 16.12.2026; its place goes to a new section), in every language of the home
 * page that is built from blocks. Every other block stays where it is; a language without it is left as it is.
 */
return new class extends Migration
{
    private const array REMOVED = ['cta'];

    public function up(): void
    {
        $pageId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($pageId === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [];
            $kept = array_values(array_filter($blocks, static fn (mixed $block): bool => ! in_array(is_array($block) ? ($block['type'] ?? null) : null, self::REMOVED, true)));

            if (count($kept) === count($blocks)) {
                continue;
            }

            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $kept] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may add the block again in the panel. */
    public function down(): void {}
};
