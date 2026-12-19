<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\Texts\TextDocuments;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The accessibility statement is written and published (user decision 18.12.2026, ADR-0837). Its text, summary and SEO title and
 * description come from `database/seeders/data/content/pages/erisilebilirlik.php`, the file a new install fills the seeded outline from.
 * Only a statement still in draft is written: it was never served, so its outline holds no text of record. An SEO title or description
 * an editor already typed is kept. The statement joins the "Policies" group of the footer menu of every language, after its last link;
 * the link is edited under Menus like the others. A second run changes nothing.
 */
return new class extends Migration
{
    private const string SLUG = 'erisilebilirlik';

    private const string FOOTER = 'footer_primary';

    public function up(): void
    {
        $page = DB::table('slugs')->join('pages', 'pages.id', '=', 'slugs.page_id')->where('slugs.slug', self::SLUG)->first(['pages.id', 'pages.status']);

        if ($page === null || $page->status !== 'draft') {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, seo: array{title: string, description: string}, blocks: array<int, mixed>}>} $file */
        $file = app(TextDocuments::class)->load('pages/'.self::SLUG);
        $default = (string) DB::table('locales')->where('is_default', true)->value('code');

        DB::transaction(function () use ($page, $file, $default): void {
            foreach (DB::table('page_translations')->where('page_id', $page->id)->get(['id', 'locale', 'title']) as $row) {
                $text = $file['locales'][$row->locale] ?? null;

                if ($text === null) {
                    continue;
                }

                $document = PageBlocks::document(app(TextDocuments::class)->blocks($text['blocks'], $row->locale));
                DB::table('page_translations')->where('id', $row->id)->update(['summary' => $text['summary'], 'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR), 'content_version' => PageBlocks::VERSION, 'is_ready' => true, 'updated_at' => now()]);
                $this->seo((int) $page->id, (string) $row->locale, $text['seo']);
                $this->footerLink((int) $page->id, (string) $row->locale, (string) $row->title, $default);
            }

            DB::table('pages')->where('id', $page->id)->update(['status' => 'published', 'published_at' => now(), 'updated_at' => now()]);
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
        app(CacheVersions::class)->bumpAfterCommit(CacheVersions::MENU);
    }

    /**
     * @param  array{title: string, description: string}  $seo
     */
    private function seo(int $pageId, string $locale, array $seo): void
    {
        $row = DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'meta_title', 'meta_description']);

        if ($row === null) {
            DB::table('seo_metadata')->insert(['page_id' => $pageId, 'locale' => $locale, 'meta_title' => $seo['title'], 'meta_description' => $seo['description'], 'created_at' => now(), 'updated_at' => now()]);

            return;
        }

        DB::table('seo_metadata')->where('id', $row->id)->update([
            'meta_title' => trim((string) $row->meta_title) === '' ? $seo['title'] : $row->meta_title,
            'meta_description' => trim((string) $row->meta_description) === '' ? $seo['description'] : $row->meta_description,
            'updated_at' => now(),
        ]);
    }

    private function footerLink(int $pageId, string $locale, string $label, string $default): void
    {
        $slug = config()->array('legal.pages.policies_index')[$locale] ?? null;

        if (! is_string($slug)) {
            return;
        }

        $path = ($locale === $default ? '/' : '/'.$locale.'/').$slug.'/';
        $parent = DB::table('menu_items')->join('menus', 'menus.id', '=', 'menu_items.menu_id')
            ->where('menus.location_key', self::FOOTER)->where('menus.locale', $locale)->whereNull('menu_items.parent_id')->where('menu_items.url', $path)
            ->first(['menu_items.id', 'menu_items.menu_id']);

        if ($parent === null || DB::table('menu_items')->where('parent_id', $parent->id)->where('page_id', $pageId)->exists()) {
            return;
        }

        DB::table('menu_items')->insert([
            'menu_id' => $parent->menu_id, 'parent_id' => $parent->id, 'label' => $label, 'link_kind' => 'page', 'page_id' => $pageId,
            'sort_order' => (int) DB::table('menu_items')->where('parent_id', $parent->id)->max('sort_order') + 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Forward only: the statement is unpublished in the panel. */
    public function down(): void {}
};
