<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Database\Seeders\Reference\ComparisonFaqSplitter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The comparison pages get the text written to the owner's writing rules (docs/01-rules/content-writing.md, CNT-00..31) in Turkish and, from it,
 * in the four other languages; five new comparison pages (kruvaze, rustik, silhouette, sineklik, plise sineklik) join the twelve. The texts are the
 * ones in `database/seeders/data/comparison-pages/*.json`. A language of an existing page is rewritten only while its first paragraph is still
 * the one the earlier seed wrote (or the new one, which makes a repeat harmless), so no text an editor changed is lost; a missing page or
 * language is created. The questions go to the FAQ list of the SEO panel (M453). Nothing to undo.
 */
return new class extends Migration
{
    /** The files in the order the pages are created (the hub lists them in that order). */
    private const array FILES = ['zebra', 'roller', 'venetian', 'sheer', 'honeycomb', 'duette', 'curtain', 'panel', 'screen', 'zip', 'blackout', 'vertical', 'kruvaze', 'rustik', 'silhouette', 'insectscreen', 'pleatedscreen'];

    /** The hashes of the plain first paragraph that any earlier version of the seed files wrote, per Turkish address and language. */
    private const array OLD_FIRST_PARAGRAPH = [
        'plise-perde-vs-zebra-perde' => ['tr' => ['aab2ff0f99602787551d2dc7aca31a23ead10180'], 'en' => ['357d8e258d3ad0927110df493d838fa19476b46d'], 'de' => ['571ef79b9c01f7cb60c14f81b5c8243d5c77c0f9'], 'fr' => ['17e30ed210898e08f26f7fc457d9d79c6c466c68'], 'nl' => ['763b5604aafb3cfcd6cfdef87cabf18b95867418']],
        'plise-perde-vs-stor-perde' => ['tr' => ['59d89548c1a9fd25b5026dfb9a51ba7d354c10cf'], 'en' => ['785a2e3ea03985e137acea0d5ba869f81cb202dd'], 'de' => ['6200a36f497b000e10467f57e6e6da42e86acc9d', '0414d5a14edcb9f672a3032faa99aad198cc146c'], 'fr' => ['f561682775f1f293f177b4424554295fed590c06'], 'nl' => ['8cd4db73325d6512fb27ce9261dd05debd04d7e5', '86efd0c073714e91731c83a5ae3054bba906e73c']],
        'plise-perde-vs-jaluzi-perde' => ['tr' => ['5a9ebfb864bd84a0b6e894ea3bdea4ef13ed8858'], 'en' => ['dd91f6dce7d4af9bea7a8002a9e31903e50a31a8'], 'de' => ['f6c09b74b58b5ddf7bb576656a957c60bf0dbae3'], 'fr' => ['bc1e2734d36a1965f9d4a264b93b6c95c4af04b3'], 'nl' => ['41cbb0ed5c0134b4d3a585d2ae10bb500fdf9bc6']],
        'plise-perde-vs-tul-perde' => ['tr' => ['b6c40df0bee8a0f193142a2a03e2b540e5cfe410'], 'en' => ['10f4ae1cb5524900bbf890232ffa326556637b90'], 'de' => ['31f1b50006feec24854218a5639348015223d780'], 'fr' => ['edf7e34e2df846d22ba0b13e3e951fa4e05cf19b'], 'nl' => ['640991ecd09802751c96254e9147f53c5fdf3c76']],
        'plise-perde-vs-honeycomb-perde' => ['tr' => ['94dfdc280e976302bee37ba96792704858122343'], 'en' => ['71ad7e8339c39f409c2f87cf697c7f719d93ffcb'], 'de' => ['7fccbb1ae8b3db3d9b23f6b695dcb88f43abdb87'], 'fr' => ['265c37be7ef3d35c0d2dbd8fe46aeef617b5c2cd'], 'nl' => ['7bb309c23d299fe125ec0554fd600910be8f515e']],
        'plise-perde-vs-duet-perde' => ['tr' => ['3226184627e24e7f17bf7d229c4cc476aef37f75'], 'en' => ['f1779e6330900f6a02604b74a3cb6027a8c37fba'], 'de' => ['2d7514a6420c87d3cd4bab4a299169ef946ba72f'], 'fr' => ['f6e5d607763abad074d90ea6956ece07f25e18ca'], 'nl' => ['6a7105ce63d6aab5631cc969f0c3fd40b390b472']],
        'plise-perde-vs-fon-perde' => ['tr' => ['57bfda134a684cad9e1d64ac40c4eecd2090c39a'], 'en' => ['792e42e67dfec877a44a3930cbcf6fb413f42f28'], 'de' => ['ddf4ae2aabbeba024a147b77b200af580bbaa785'], 'fr' => ['9dcf84ec65af18399bfeb2fad65a7813d6b71afe'], 'nl' => ['923b459698b11eb5d728339951541938b46010b9']],
        'plise-perde-vs-japon-perde' => ['tr' => ['ac38dd5a5da2a696a7d2308b955c1494ecb77881'], 'en' => ['081061c8b2bb12e7ecd0d725d0dc18d8728b180a'], 'de' => ['495dfe4fb0019bac62fbc0b69add23a116719b3d'], 'fr' => ['d3cb5fcf4df8bc63bc10d2c80a6caa1b089754a7'], 'nl' => ['d74533ed5e3e534b61c62cbeb4762cbe09de234e']],
        'plise-perde-vs-screen-perde' => ['tr' => ['e842a2c01ec7bac72520175b97ce2a028b18fc43'], 'en' => ['4cae2e52e3ac05c93f062e8262ffcab1304d967c'], 'de' => ['bb03612374baa94195d1077230d989e51a5071c3'], 'fr' => ['c5a301ce350997b5534763e261ea4cef7315fb97'], 'nl' => ['4bafc0de2c77225a4c2fb064dad5e59cf6b2aa03']],
        'plise-perde-vs-zip-perde' => ['tr' => ['11bdc1f0cea82da3b1e1c082590e2e442721cc19'], 'en' => ['932c025e8e2223d82f8a8ffebc0bf6cafa5a8d79'], 'de' => ['920da9a0d8a3728e883b6214355864c5fe16d1fe'], 'fr' => ['be79707ff8afae7b5d89ac1ec9410b482ffb74f0'], 'nl' => ['4d4551a004f56222cfd6f485ffe57f56ec1ddab2']],
        'plise-perde-vs-karartma-perde' => ['tr' => ['6067715beabb2aac3ce9ecfea848487d6fa830e5'], 'en' => ['b39fc985509662d9e7a6448a07608f07bf7f886c'], 'de' => ['e7a6ea832b70eb7e2244f8f6f3dd521ae720b9e9'], 'fr' => ['31ef8c56f481166093e90cb7395378da2c314215'], 'nl' => ['ce05e495e747036184cd14510e2e8e94b083ec73']],
        'plise-perde-vs-dikey-perde' => ['tr' => ['6d678909827001a368ddcaddebcad5da7696262f'], 'en' => ['3e1051343d290e0a03781fe95b01a8214fca5a85'], 'de' => ['72aec99d85fae40d5d45eacaf5d38f034cba64f7'], 'fr' => ['5080b9f96da8064bced30abc39ba04d5a4683c8c'], 'nl' => ['cfd6e9554a8e81c04b445142fa8055e9f43039ca']],
    ];

    public function up(): void
    {
        $active = app(Locales::class)->codes();
        $splitter = new ComparisonFaqSplitter;

        foreach (self::FILES as $file) {
            /** @var array{kind: string, locales: array<string, array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>}>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/comparison-pages/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($definition, $rows, $splitter): void {
                $pageId = $this->pageId($rows) ?? Page::query()->create(['kind' => $definition['kind'], 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()])->id;

                foreach ($rows as $locale => $row) {
                    $this->translate($pageId, (string) $locale, $row, $splitter, (string) $definition['locales']['tr']['slug']);
                }
            });
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, array{slug: string}>  $rows
     */
    private function pageId(array $rows): ?int
    {
        foreach ($rows as $locale => $row) {
            $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                return (int) $pageId;
            }
        }

        return null;
    }

    /**
     * @param  array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>}  $row
     */
    private function translate(int $pageId, string $locale, array $row, ComparisonFaqSplitter $splitter, string $turkishSlug): void
    {
        $split = $splitter->split($row['blocks']);
        $document = json_encode(PageBlocks::document($split['blocks']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $faq = $split['faq'] === [] ? null : json_encode($split['faq'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $current = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);

        if ($current === null) {
            if (DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->exists()) {
                return;
            }

            DB::table('page_translations')->insert(['page_id' => $pageId, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'], 'content_blocks' => $document, 'content_version' => PageBlocks::VERSION, 'is_ready' => true, 'created_at' => now(), 'updated_at' => now()]);

            if (! DB::table('slugs')->where('page_id', $pageId)->where('locale', $locale)->exists()) {
                DB::table('slugs')->insert(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $pageId, 'is_reserved' => false, 'created_at' => now(), 'updated_at' => now()]);
            }
        } elseif ($this->isUnchanged((string) $current->content_blocks, $split['blocks'], self::OLD_FIRST_PARAGRAPH[$turkishSlug][$locale] ?? [])) {
            DB::table('page_translations')->where('id', $current->id)->update(['summary' => $row['summary'], 'content_blocks' => $document, 'content_version' => PageBlocks::VERSION, 'is_ready' => true, 'updated_at' => now()]);
        } else {
            return;
        }

        $seo = ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => $faq, 'updated_at' => now()];

        if (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->exists()) {
            DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update($seo);
        } else {
            DB::table('seo_metadata')->insert($seo + ['page_id' => $pageId, 'locale' => $locale, 'created_at' => now()]);
        }
    }

    /**
     * True while the stored first paragraph is the one the earlier seed wrote or the new one.
     *
     * @param  list<array<string, mixed>>  $newBlocks
     * @param  list<string>  $oldHashes
     */
    private function isUnchanged(string $storedDocument, array $newBlocks, array $oldHashes): bool
    {
        $stored = $this->firstParagraphHash((array) (json_decode($storedDocument, true)['blocks'] ?? []));

        return $stored !== null && (in_array($stored, $oldHashes, true) || $stored === $this->firstParagraphHash($newBlocks));
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     */
    private function firstParagraphHash(array $blocks): ?string
    {
        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'paragraph') {
                return sha1(RichText::plain((string) ($block['text'] ?? '')));
            }
        }

        return null;
    }

    public function down(): void {}
};
