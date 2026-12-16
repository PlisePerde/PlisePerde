<?php

declare(strict_types=1);

use App\Models\Media;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The glass balcony category is removed for good (15.12.2026, owner's decision: outside the shop's purpose, delete rather than hide;
 * ADR-0814). Unlike any other category it is deleted, not archived (an exception to SCT-10): it never held a product, so no order,
 * cart or product points at it. Its address in every language answers one 301 to the glass balcony usage area page of the same
 * language, which stays; a link in a text is pointed there directly, so no internal link passes through the redirect. Its footer
 * links, related-link rows, SEO rows, texts, addresses and cover picture with its small versions go with it. A category that has
 * meanwhile gained a product or a subcategory is left alone.
 */
return new class extends Migration
{
    private const string CATEGORY = '01M8ZND4PVBQ4TYRY23924FVVJ';

    private const string USAGE_AREA_PAGE = '01M96CF2M01AP0DQAQS7VWSDHK';

    /** @var array<string, list<string>> the text columns that may link to the category, per table */
    private const array LINKING_TEXTS = [
        'page_translations' => ['content_blocks', 'summary'],
        'post_translations' => ['content_blocks'],
        'category_translations' => ['description', 'lower_text'],
        'product_translations' => ['description'],
        'seo_metadata' => ['faq'],
    ];

    public function up(): void
    {
        $id = DB::table('categories')->where('public_id', self::CATEGORY)->value('id');

        if ($id === null || DB::table('category_product')->where('category_id', $id)->exists() || DB::table('categories')->where('parent_id', $id)->exists()) {
            return;
        }

        $default = (string) DB::table('locales')->where('is_default', true)->value('code');
        $pageId = DB::table('pages')->where('public_id', self::USAGE_AREA_PAGE)->value('id');

        foreach (DB::table('slugs')->where('category_id', $id)->get(['locale', 'slug']) as $row) {
            $locale = (string) data_get($row, 'locale');
            $slug = (string) data_get($row, 'slug');
            $prefix = $locale === $default ? '/' : '/'.$locale.'/';
            $target = $pageId === null ? null : DB::table('slugs')->where('page_id', $pageId)->where('locale', $locale)->value('slug');
            $newPath = is_string($target) ? $prefix.$target.'/' : null;

            $this->redirect($locale, $prefix.$slug.'/', $newPath);

            if ($newPath !== null) {
                $this->repointLinks($slug, $prefix.$slug.'/', $newPath);
            }
        }

        foreach (Media::query()->where('model_type', 'App\\Models\\Category')->where('model_id', $id)->get() as $cover) {
            $cover->delete();
        }

        if (Schema::hasTable('related_links') && Schema::hasTable('related_link_modes')) {
            DB::table('related_links')->where(['source_type' => 'category', 'source_id' => $id])->delete();
            DB::table('related_links')->where(['target_type' => 'category', 'target_id' => $id])->delete();
            DB::table('related_link_modes')->where(['source_type' => 'category', 'source_id' => $id])->delete();
        }

        DB::table('categories')->where('redirect_category_id', $id)->update(['redirect_category_id' => null, 'updated_at' => now()]);
        DB::table('menu_items')->where('category_id', $id)->delete();
        DB::table('warranty_policies')->where('category_id', $id)->delete();
        DB::table('slugs')->where('category_id', $id)->delete();
        DB::table('seo_metadata')->where('category_id', $id)->delete();
        DB::table('category_translations')->where('category_id', $id)->delete();
        DB::table('categories')->where('id', $id)->delete();

        app(CacheVersions::class)->bumpAfterCommit(
            CacheVersions::PAGE, CacheVersions::MD, CacheVersions::SITEMAP, CacheVersions::LLMS, CacheVersions::MENU, CacheVersions::SLUGS,
            CacheVersions::REDIRECTS, ListingCatalog::CACHE_GROUP,
        );
    }

    /** Forward only: a category is created again in the panel, a redirect is removed there. */
    public function down(): void {}

    /**
     * One answer for the old address: 301 to the usage area page, or 410 where that page has no address in the language. A redirect
     * that already led to the old address is pointed at the same place, so no chain is sent.
     */
    private function redirect(string $locale, string $oldPath, ?string $newPath): void
    {
        $answer = ['target_path' => $newPath, 'status_code' => $newPath === null ? 410 : 301, 'updated_at' => now()];

        DB::table('redirects')->where('target_path', $oldPath)->where('source_path', '!=', (string) $newPath)->update($answer);

        if (DB::table('redirects')->where('source_path', $oldPath)->exists()) {
            DB::table('redirects')->where('source_path', $oldPath)->update([...$answer, 'reason' => 'manual']);

            return;
        }

        DB::table('redirects')->insert([
            ...$answer, 'locale' => $locale, 'source_path' => $oldPath, 'reason' => 'manual', 'hit_count' => 0, 'public_id' => (string) Str::ulid(), 'created_at' => now(),
        ]);
    }

    /**
     * Points the links of a text at the usage area page: the plain address and its JSON-escaped form (`\/nl\/…\/`) in the blocks.
     */
    private function repointLinks(string $slug, string $oldPath, string $newPath): void
    {
        $replacements = [$oldPath => $newPath, str_replace('/', '\\/', $oldPath) => str_replace('/', '\\/', $newPath)];

        foreach (self::LINKING_TEXTS as $table => $columns) {
            foreach ($columns as $column) {
                foreach (DB::table($table)->where($column, 'like', '%'.$slug.'%')->get(['id', $column]) as $row) {
                    $text = (string) data_get($row, $column);
                    $changed = strtr($text, $replacements);

                    if ($changed !== $text) {
                        DB::table($table)->where('id', data_get($row, 'id'))->update([$column => $changed]);
                    }
                }
            }
        }
    }
};
