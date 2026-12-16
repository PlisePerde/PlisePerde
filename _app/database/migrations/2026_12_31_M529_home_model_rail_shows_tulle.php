<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The home page's model row shows the tulle pleated blinds again in every language (owner's request 16.12.2026): the glass
 * balcony category is gone, so tulle takes its place beside the other models. Only the tulle category leaves the block's hidden list.
 */
return new class extends Migration
{
    private const string TULLE_SLUG = 'tul-plise-perde';

    public function up(): void
    {
        $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::TULLE_SLUG)->whereNotNull('category_id')->value('category_id');
        $tulle = $categoryId === null ? null : DB::table('categories')->where('id', $categoryId)->value('public_id');
        $pageId = DB::table('pages')->where('kind', Page::KIND_HOME)->value('id');

        if (! is_string($tulle) || $pageId === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'content_blocks']) as $row) {
            $content = json_decode((string) $row->content_blocks, true);

            if (! is_array($content) || ! is_array($content['blocks'] ?? null)) {
                continue;
            }

            foreach ($content['blocks'] as $index => $block) {
                if (is_array($block) && ($block['type'] ?? null) === 'categories' && is_array($block['hidden_category_ids'] ?? null)) {
                    $content['blocks'][$index]['hidden_category_ids'] = array_values(array_diff($block['hidden_category_ids'], [$tulle]));
                }
            }

            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The row stays as it is; the hidden list is edited on the home page in the panel.
    }
};
