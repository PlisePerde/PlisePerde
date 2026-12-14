<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Database\Seeders\Reference\ComparisonFaqSplitter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The questions of the comparison pages move from a FAQ block in the content to the FAQ list of the SEO panel (`seo_metadata.faq`), the one
 * place that list is edited, drawn and written into the FAQPage markup. A page whose SEO list already has questions keeps them and only
 * loses the block. There is nothing to undo, the questions stay in the SEO list.
 */
return new class extends Migration
{
    public function up(): void
    {
        $splitter = new ComparisonFaqSplitter;
        $kinds = [Page::KIND_COMPARISON_HUB, Page::KIND_COMPARISON_ITEM];

        $translations = DB::table('page_translations')->join('pages', 'pages.id', '=', 'page_translations.page_id')->whereIn('pages.kind', $kinds)
            ->get(['page_translations.id', 'page_translations.page_id', 'page_translations.locale', 'page_translations.content_blocks']);

        foreach ($translations as $translation) {
            $blocks = array_values((array) (json_decode((string) $translation->content_blocks, true)['blocks'] ?? []));
            $split = $splitter->split($blocks);

            if (count($split['blocks']) === count($blocks)) {
                continue;
            }

            $row = DB::table('seo_metadata')->where('page_id', $translation->page_id)->where('locale', $translation->locale)->first(['id', 'faq']);
            $faq = json_encode($split['faq'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            if ($row === null) {
                DB::table('seo_metadata')->insert(['page_id' => $translation->page_id, 'locale' => $translation->locale, 'faq' => $faq, 'created_at' => now(), 'updated_at' => now()]);
            } elseif (in_array($row->faq, [null, '', '[]', 'null'], true)) {
                DB::table('seo_metadata')->where('id', $row->id)->update(['faq' => $faq, 'updated_at' => now()]);
            }

            DB::table('page_translations')->where('id', $translation->id)->update(['content_blocks' => json_encode(PageBlocks::document($split['blocks']), JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
