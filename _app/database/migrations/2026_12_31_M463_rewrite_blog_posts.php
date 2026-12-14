<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The eleven blog guides get the text written to the owner's writing rules (docs/01-rules/content-writing.md, CNT-00..31) in Turkish and,
 * from it, in the four other languages: each guide answers its own title and nothing else, the questions move to the FAQ list of the SEO
 * panel, and the search title and description follow the house lengths. Titles and addresses of the Turkish text are unchanged; the
 * research behind them is `docs/research/blog-posts/`. The texts are in `database/seeders/data/posts/*.json`. A language of a post is
 * rewritten only while its first paragraph is one an earlier seed wrote (`posts-previous.json`) or the new one, so a text an editor changed
 * in the panel is never lost; a repeat is harmless. The post is marked as changed today, every rewritten language as not yet reviewed, and
 * the other languages as drafted by the assistant. Nothing to undo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $active = app(Locales::class)->codes();
        $default = config()->string('store_pages.default_locale');
        /** @var array<string, array<string, string>> $previous */
        $previous = json_decode((string) file_get_contents(database_path('seeders/data/posts-previous.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($active, $default, $previous): void {
            foreach (glob(database_path('seeders/data/posts/*.json')) ?: [] as $path) {
                $slug = basename($path, '.json');
                $postId = DB::table('slugs')->where('locale', $default)->where('slug', $slug)->value('post_id');

                if ($postId === null) {
                    continue;
                }

                /** @var array{locales: array<string, array<string, mixed>>} $definition */
                $definition = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
                $changed = false;

                foreach (array_intersect_key($definition['locales'], array_flip($active)) as $locale => $row) {
                    $changed = $this->rewrite((int) $postId, (string) $locale, $row, $previous[$slug][$locale] ?? null, $locale !== $default) || $changed;
                }

                if ($changed) {
                    DB::table('posts')->where('id', $postId)->update(['content_updated_at' => now(), 'updated_at' => now()]);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function rewrite(int $postId, string $locale, array $row, ?string $oldHash, bool $drafted): bool
    {
        $current = DB::table('post_translations')->where('post_id', $postId)->where('locale', $locale)->first(['id', 'content_blocks']);

        if ($current === null) {
            return false;
        }

        $stored = $this->firstParagraphHash((array) (json_decode((string) $current->content_blocks, true)['blocks'] ?? []));

        if ($stored !== null && $stored !== $oldHash && $stored !== $this->firstParagraphHash((array) $row['blocks'])) {
            return false;
        }

        $document = PageBlocks::document((array) $row['blocks']);

        DB::table('post_translations')->where('id', $current->id)->update([
            'title' => $row['title'], 'excerpt' => $row['excerpt'],
            'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'content_version' => PageBlocks::VERSION, 'reading_minutes' => $this->readingMinutes($document),
            'is_ready' => true, 'updated_at' => now(),
            'reviewed_at' => null,
            ...($drafted ? ['ai_drafted_at' => now()] : []),
        ]);

        $seo = [
            'meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'],
            'faq' => json_encode(array_values((array) ($row['faq'] ?? [])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ];

        if (DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale)->exists()) {
            DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale)->update($seo);
        } else {
            DB::table('seo_metadata')->insert($seo + ['post_id' => $postId, 'locale' => $locale, 'created_at' => now()]);
        }

        return true;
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
