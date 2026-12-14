<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Database\Seeders\Reference\ComparisonHubSections;
use Database\Seeders\Reference\ComparisonPagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The comparisons hub gets the sections of its second design (spec 079 v2): choose by priority, a caption and clear price words on the
 * matrix, the cases where another system wins, and a next step. A language that already has them is left alone, and the text an editor
 * wrote stays; only new blocks are placed around it. It also makes the library folder for the card pictures of the comparison pages. There is nothing to undo, because the blocks are ordinary content.
 */
return new class extends Migration
{
    public function up(): void
    {
        $hub = Page::query()->where('kind', Page::KIND_COMPARISON_HUB)->first();

        if (! $hub instanceof Page) {
            return;
        }

        // The pictures of the comparison pages are kept in a library folder of their own.
        if (! DB::table('media_folders')->where('name', ComparisonPagesSeeder::PICTURE_FOLDER)->exists()) {
            DB::table('media_folders')->insert(['parent_id' => null, 'name' => ComparisonPagesSeeder::PICTURE_FOLDER, 'sort_order' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }

        $sections = app(ComparisonHubSections::class);

        foreach (DB::table('page_translations')->where('page_id', $hub->id)->get(['id', 'locale', 'content_blocks']) as $translation) {
            $blocks = $sections->apply(array_values((array) (json_decode((string) $translation->content_blocks, true)['blocks'] ?? [])), (string) $translation->locale);

            if ($blocks !== null) {
                DB::table('page_translations')->where('id', $translation->id)->update(['content_blocks' => json_encode(PageBlocks::document($blocks), JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
