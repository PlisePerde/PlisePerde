<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\ReadingTime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The cleaning post hands the washing steps over to the post that now owns them (M595; owner's approval, 19.12.2026), so the two do not
 * compete for the same question: its section on hand washing and drying becomes one paragraph that links there. A language whose
 * section an editor already renamed stays as it is. Texts: `database/seeders/data/cleaning-post-washing-handover.json`. Forward only.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-temizligi-nasil-yapilir';

    public function up(): void
    {
        $postId = DB::table('slugs')->where('locale', config()->string('store_pages.default_locale'))->where('slug', self::SLUG)->value('post_id');

        if ($postId === null) {
            return;
        }

        /** @var array{locales: array<string, array{old_heading: string, heading: string, text: string, meta_description: string}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/cleaning-post-washing-handover.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($definition, $postId): void {
            foreach ($definition['locales'] as $locale => $row) {
                $translation = DB::table('post_translations')->where('post_id', $postId)->where('locale', $locale)->first(['id', 'content_blocks']);
                $blocks = $translation === null ? null : $this->handedOver((array) (json_decode((string) $translation->content_blocks, true)['blocks'] ?? []), $row);

                if ($translation === null || $blocks === null) {
                    continue;
                }

                $document = PageBlocks::document($blocks);
                DB::table('post_translations')->where('id', $translation->id)->update([
                    'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'reading_minutes' => ReadingTime::minutes($document['blocks']), 'updated_at' => now(),
                ]);
                DB::table('seo_metadata')->where('post_id', $postId)->where('locale', $locale)->update(['meta_description' => $row['meta_description'], 'updated_at' => now()]);
            }

            DB::table('posts')->where('id', $postId)->update(['content_updated_at' => now(), 'updated_at' => now()]);
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}

    /**
     * The blocks with the section under the old heading, up to the next main heading, replaced; null when the section is not there.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @param  array{old_heading: string, heading: string, text: string, meta_description: string}  $row
     * @return list<array<string, mixed>>|null
     */
    private function handedOver(array $blocks, array $row): ?array
    {
        $kept = [];
        $inside = false;
        $found = false;

        foreach ($blocks as $block) {
            $isMainHeading = ($block['type'] ?? null) === 'heading' && (int) ($block['level'] ?? 2) === 2;

            if ($isMainHeading) {
                $inside = ($block['text'] ?? null) === $row['old_heading'];
            }

            if ($isMainHeading && $inside) {
                $found = true;
                array_push($kept, ['type' => 'heading', 'level' => 2, 'text' => $row['heading']], ['type' => 'paragraph', 'text' => $row['text']]);
            }

            if (! $inside) {
                $kept[] = $block;
            }
        }

        return $found ? $kept : null;
    }
};
