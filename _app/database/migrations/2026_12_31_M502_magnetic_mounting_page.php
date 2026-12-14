<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Database\Seeders\Reference\MountingPagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The seventh mounting type, "Mıknatıslı Plise Perde" (14.12.2026, owner's request): its page in every language, written to the owner's
 * writing rules (docs/01-rules/content-writing.md) from the research in `docs/research/magnetic-mounting-page.md`; the hub names seven
 * ways instead of six and lists the new one; the page stands above the motorized one on the Mountings screen and in the footer group
 * "Montaj Türleri" of every language. The hub text of a language is rewritten only while its first paragraph is the one the earlier seed
 * wrote, so a text an editor changed in the panel is kept; the footer link is added once. Nothing to undo: the page is edited and
 * unpublished in the panel.
 */
return new class extends Migration
{
    /** The first paragraph of the hub as the earlier seed wrote it (sha1 of the plain text), per language. */
    private const array OLD_HUB = [
        'tr' => '7441e6fbcb47a52c1307c4ede088df4c79f8c5b0',
        'en' => '5565314d6485a6aded33944d9c6fa7a1683d4ff8',
        'de' => '4921d4633ede57cc9ee2c84ebcd088fc726ed016',
        'fr' => '4b904ca0cc783cfc88222ce5bf0c7a7d78031b66',
        'nl' => '47b93ff85ed58f18c361bc8d77bfb36952235e0f',
    ];

    private const string MOTOR_SLUG = 'motorlu-plise-perde';

    private const string MAGNET_SLUG = 'miknatisli-plise-perde';

    public function up(): void
    {
        // A fresh database has no language yet; the seeder (run with the other reference data) then writes every page.
        if (app(Locales::class)->codes() === [] || ! DB::table('slugs')->where('locale', 'tr')->where('slug', 'plise-perde-montaji')->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $this->rewriteHub();
            (new MountingPagesSeeder)->run();
            $this->placeAboveMotor();
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function rewriteHub(): void
    {
        /** @var array{locales: array<string, array<string, mixed>>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/mountings/hub.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach (array_intersect_key($definition['locales'], array_flip(app(Locales::class)->codes())) as $locale => $row) {
            $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');
            $current = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);

            if ($current === null) {
                continue;
            }

            $stored = $this->firstParagraphHash((array) (json_decode((string) $current->content_blocks, true)['blocks'] ?? []));

            if ($stored !== (self::OLD_HUB[$locale] ?? null)) {
                continue;
            }

            DB::table('page_translations')->where('id', $current->id)->update([
                'title' => $row['title'], 'summary' => $row['summary'],
                'content_blocks' => json_encode(PageBlocks::document((array) $row['blocks']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'content_version' => PageBlocks::VERSION, 'updated_at' => now(),
            ]);

            $seo = ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => json_encode(array_values((array) ($row['faq'] ?? [])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()];

            if (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->exists()) {
                DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update($seo);
            } else {
                DB::table('seo_metadata')->insert($seo + ['page_id' => $pageId, 'locale' => $locale, 'created_at' => now()]);
            }
        }
    }

    /**
     * The new page takes the place before the motorized one on the screen and in every footer group that lists it.
     */
    private function placeAboveMotor(): void
    {
        $motorId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::MOTOR_SLUG)->value('page_id');
        $magnetId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::MAGNET_SLUG)->value('page_id');

        if ($motorId === null || $magnetId === null) {
            return;
        }

        $motorOrder = (int) DB::table('mountings')->where('page_id', $motorId)->value('sort_order');
        $magnetOrder = (int) DB::table('mountings')->where('page_id', $magnetId)->value('sort_order');

        if ($magnetOrder >= $motorOrder) {
            DB::table('mountings')->where('page_id', $motorId)->update(['sort_order' => $magnetOrder + 1, 'updated_at' => now()]);
        }

        foreach (DB::table('menu_items')->where('page_id', $motorId)->whereNotNull('parent_id')->get(['id', 'menu_id', 'parent_id', 'sort_order']) as $motor) {
            $locale = DB::table('menus')->where('id', $motor->menu_id)->value('locale');
            $title = DB::table('page_translations')->where('page_id', $magnetId)->where('locale', $locale)->value('title');

            if (! is_string($title) || $title === '' || DB::table('menu_items')->where('parent_id', $motor->parent_id)->where('page_id', $magnetId)->exists()) {
                continue;
            }

            DB::table('menu_items')->where('parent_id', $motor->parent_id)->where('sort_order', '>=', $motor->sort_order)->increment('sort_order');
            DB::table('menu_items')->insert([
                'menu_id' => $motor->menu_id, 'parent_id' => $motor->parent_id, 'label' => mb_substr($title, 0, 100), 'link_kind' => 'page', 'page_id' => $magnetId,
                'opens_new_tab' => false, 'sort_order' => $motor->sort_order, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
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

    /** Forward only: the page and its footer link are edited in the panel. */
    public function down(): void {}
};
