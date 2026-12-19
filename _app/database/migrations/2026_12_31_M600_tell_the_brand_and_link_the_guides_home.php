<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The brand page tells who makes the blinds, the author page says what the team writes, and five guides link to the home page where they
 * first name the product (spec 111, ADR-0855). Texts an editor changed since stay as they are.
 */
return new class extends Migration
{
    private const array OLD_META_TITLES = ['tr' => 'FENETRE | Plise Perde Sistemleri', 'en' => 'FENETRE | Pleated Blind Systems', 'de' => 'FENETRE | Maßgefertigte Plissee-Systeme', 'fr' => 'FENETRE | Systèmes de stores plissés', 'nl' => 'FENETRE | Plisségordijnsystemen'];

    public function up(): void
    {
        /** @var array{brand: array<string, array{meta_title: string, meta_description: string, summary: string, blocks: list<array<string, mixed>>}>, author_bios: array<string, string>, posts: array{slugs: list<string>, words: array<string, list<string>>, home: array<string, string>}} $texts */
        $texts = json_decode((string) file_get_contents(database_path('seeders/data/home-focus.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->brand($texts['brand']);

        $team = DB::table('author_profiles')->where('locale', 'tr')->where('slug', 'plise-perde-ekibi')->value('user_id');

        foreach ($team === null ? [] : $texts['author_bios'] as $locale => $bio) {
            DB::table('author_profiles')->where('user_id', $team)->where('locale', $locale)->whereNull('bio')->update(['bio' => $bio, 'updated_at' => now()]);
        }

        $this->linkHome($texts['posts']);

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only. */
    public function down(): void {}

    /**
     * @param  array<string, array{meta_title: string, meta_description: string, summary: string, blocks: list<array<string, mixed>>}>  $brand
     */
    private function brand(array $brand): void
    {
        $pageId = DB::table('brands')->where('name', 'FENETRE')->value('page_id');

        foreach ($pageId === null ? [] : $brand as $locale => $text) {
            // The old meta title marks a page nobody has rewritten since.
            $isOld = DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->where('meta_title', self::OLD_META_TITLES[$locale])
                ->update(['meta_title' => $text['meta_title'], 'meta_description' => $text['meta_description'], 'updated_at' => now()]);

            if ($isOld === 0) {
                continue;
            }

            foreach (DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->get(['id', 'content_blocks']) as $row) {
                $document = ['blocks' => $text['blocks']] + (array) json_decode((string) $row->content_blocks, true);
                DB::table('page_translations')->where('id', $row->id)->update(['summary' => $text['summary'], 'content_blocks' => $this->encode($document), 'updated_at' => now()]);
            }
        }
    }

    /**
     * @param  array{slugs: list<string>, words: array<string, list<string>>, home: array<string, string>}  $posts
     */
    private function linkHome(array $posts): void
    {
        $ids = DB::table('slugs')->where('locale', 'tr')->whereIn('slug', $posts['slugs'])->pluck('post_id');

        foreach (DB::table('post_translations')->whereIn('post_id', $ids)->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = (array) json_decode((string) $row->content_blocks, true);
            $home = $posts['home'][$row->locale] ?? null;

            if ($home === null || str_contains((string) json_encode($document, JSON_UNESCAPED_SLASHES), 'href=\"'.$home.'\"')) {
                continue;
            }

            foreach ($document['blocks'] as &$block) {
                $linked = $block['type'] === 'paragraph' ? $this->link($block['text'], $posts['words'][$row->locale], $home) : null;

                if ($linked !== null) {
                    $block['text'] = $linked;
                    DB::table('post_translations')->where('id', $row->id)->update(['content_blocks' => $this->encode($document), 'updated_at' => now()]);

                    break;
                }
            }

            unset($block);
        }
    }

    /**
     * Links the first whole word or phrase that names the product, outside links that are already there.
     *
     * @param  list<string>  $words
     */
    private function link(string $html, array $words, string $home): ?string
    {
        $names = implode('|', array_map(static fn (string $word): string => preg_quote($word, '/'), $words));
        $count = 0;
        $linked = preg_replace('/<a\b.*?<\/a>(*SKIP)(*F)|(?<![\p{L}-])(?:'.$names.')(?![\p{L}-])/su', '<a href="'.$home.'" rel="noopener noreferrer">$0</a>', $html, 1, $count);

        return $count === 1 ? $linked : null;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
};
