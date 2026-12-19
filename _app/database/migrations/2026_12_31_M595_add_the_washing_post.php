<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\ReadingTime;
use App\Services\Localization\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The post "Plise Perde Nasıl Yıkanır?" (owner's request, 19.12.2026) answers only the washing question: the care symbols, the bath in
 * seven steps, an hour-by-hour drying plan and what can go wrong afterwards. Dusting, stains and the choice of method stay with the
 * cleaning post, which it links to and whose author and categories it takes. The texts are in
 * `database/seeders/data/posts/plise-perde-nasil-yikanir.json`. The cover picture is added in the panel. Forward only; a repeat is harmless.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-nasil-yikanir';

    private const string SIBLING = 'plise-perde-temizligi-nasil-yapilir';

    public function up(): void
    {
        $default = config()->string('store_pages.default_locale');
        $address = static fn (string $slug) => DB::table('slugs')->where('locale', $default)->where('slug', $slug);
        $sibling = DB::table('posts')->where('id', $address(self::SIBLING)->value('post_id'))->first(['id', 'author_user_id']);

        if ($sibling === null || $address(self::SLUG)->exists()) {
            return;
        }

        /** @var array{locales: array<string, array{title: string, slug: string, excerpt: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/posts/'.self::SLUG.'.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($definition, $sibling, $default): void {
            $stamps = ['created_at' => now(), 'updated_at' => now()];
            $postId = DB::table('posts')->insertGetId([
                'public_id' => (string) Str::ulid(), 'status' => 'published', 'published_at' => '2026-12-18 21:00:00', 'content_updated_at' => '2026-12-18 21:00:00',
                'author_user_id' => $sibling->author_user_id, 'is_cornerstone' => false, ...$stamps,
            ]);

            foreach (array_intersect_key($definition['locales'], array_flip(app(Locales::class)->codes())) as $locale => $row) {
                $document = PageBlocks::document($row['blocks']);

                DB::table('post_translations')->insert([
                    'post_id' => $postId, 'locale' => $locale, 'title' => $row['title'], 'excerpt' => $row['excerpt'],
                    'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'content_version' => PageBlocks::VERSION,
                    'reading_minutes' => ReadingTime::minutes($document['blocks']), 'is_ready' => true,
                    'ai_drafted_at' => $locale === $default ? null : now(), ...$stamps,
                ]);
                DB::table('slugs')->insert(['locale' => $locale, 'slug' => $row['slug'], 'post_id' => $postId, 'is_reserved' => false, ...$stamps]);
                DB::table('seo_metadata')->insert([
                    'post_id' => $postId, 'locale' => $locale, 'meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'],
                    'faq' => json_encode($row['faq'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), ...$stamps,
                ]);
            }

            foreach (DB::table('blog_category_post')->where('post_id', $sibling->id)->get(['blog_category_id', 'is_primary']) as $category) {
                DB::table('blog_category_post')->insert(['blog_category_id' => $category->blog_category_id, 'post_id' => $postId, 'is_primary' => $category->is_primary, ...$stamps]);
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
