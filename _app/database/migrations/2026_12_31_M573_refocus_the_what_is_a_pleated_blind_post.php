<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "what is a pleated blind" post answers only its own question (user decision 18.12.2026, ADR-0842): definition, the origin of the
 * name, the four conditions that make a blind a pleated one, the look-alikes, a short history, common myths and a map to the pages that
 * own the other questions. Figures, light groups, places of use, limits, child safety and buying checks left it, because the features
 * page, the fabric guide, the usage pages and the child safety page own them; both pages had competed for "plise perde özellikleri".
 * Every active language is rewritten from `database/seeders/data/posts/plise-perde-nedir.json` with its search title, description and
 * questions; the title and address stay. Forward only.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-nedir';

    public function up(): void
    {
        $default = config()->string('store_pages.default_locale');
        $postId = DB::table('slugs')->where('locale', $default)->where('slug', self::SLUG)->value('post_id');

        if ($postId === null) {
            return;
        }

        /** @var array{locales: array<string, array{title: string, excerpt: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/posts/'.self::SLUG.'.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($definition, $postId, $default): void {
            foreach (array_intersect_key($definition['locales'], array_flip(app(Locales::class)->codes())) as $locale => $row) {
                $document = PageBlocks::document($row['blocks']);

                DB::table('post_translations')->where('post_id', $postId)->where('locale', $locale)->update([
                    'title' => $row['title'], 'excerpt' => $row['excerpt'],
                    'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'content_version' => PageBlocks::VERSION, 'reading_minutes' => $this->readingMinutes($document),
                    'is_ready' => true, 'reviewed_at' => null, 'updated_at' => now(),
                    ...($locale !== $default ? ['ai_drafted_at' => now()] : []),
                ]);

                $seo = ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => json_encode($row['faq'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()];

                if (DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale)->exists()) {
                    DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale)->update($seo);
                } else {
                    DB::table('seo_metadata')->insert($seo + ['post_id' => $postId, 'locale' => $locale, 'created_at' => now()]);
                }
            }

            DB::table('posts')->where('id', $postId)->update(['content_updated_at' => now(), 'updated_at' => now()]);
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array{v: int, blocks: list<array<string, mixed>>}  $document
     */
    private function readingMinutes(array $document): int
    {
        $words = 0;

        foreach ($document['blocks'] as $block) {
            array_walk_recursive($block, static function (mixed $value, string|int $key) use (&$words): void {
                if (is_string($value) && ! in_array($key, ['type', 'level', 'ordered'], true)) {
                    $words += (int) preg_match_all('/[\p{L}\p{N}]+/u', RichText::plain($value));
                }
            });
        }

        return max(1, (int) ceil($words / config()->integer('blog.words_per_minute')));
    }

    public function down(): void {}
};
