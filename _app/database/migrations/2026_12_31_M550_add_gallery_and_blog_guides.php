<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ADR-0824 (owner's decision 17.12.2026): the gallery and the blog index carried too little text for their markup (Semrush "low text to
 * HTML ratio"). Each gets a guide below its list, written to the owner's writing rules (docs/01-rules/content-writing.md) in Turkish and,
 * from it, in the four other languages:
 *
 * - the gallery's own text (its page blocks) becomes the guide in `database/seeders/data/corporate/gallery.json`, which a new install
 *   seeds as well. A language is rewritten only while its text is still one of the short texts written before (its headings in
 *   `OLD_GALLERY_HEADINGS`) and the file holds the new one, so an editor's own text is never overwritten;
 * - the blog's guide (`blog_index_texts.lower_text`, M549) comes from `database/seeders/data/blog/index-texts.json` and is written only
 *   where the field is empty.
 *
 * A second run changes nothing. Nothing to undo.
 */
return new class extends Migration
{
    /** @var array<string, list<list<string>>> the headings of the short gallery texts before the guide, per language */
    private const array OLD_GALLERY_HEADINGS = [
        'tr' => [['Uygulama Örnekleri', 'Benzer Bir Görünüm İçin'], ['Uygulama Örnekleri', 'Benzer Bir Görünüm İçin', 'Mekâna Göre İlham']],
        'en' => [['Installation Examples', 'For a Similar Look'], ['Installation Examples', 'For a Similar Look', 'Inspiration by Room']],
        'de' => [['Beispiele aus der Praxis', 'Für einen ähnlichen Look'], ['Beispiele aus der Praxis', 'Für einen ähnlichen Look', 'Inspiration nach Raum']],
        'fr' => [['Exemples de pose', 'Pour un rendu similaire'], ['Exemples de pose', 'Pour un rendu similaire', 'S’inspirer selon la pièce']],
        'nl' => [['Voorbeelden uit de praktijk', 'Voor een vergelijkbare look'], ['Voorbeelden uit de praktijk', 'Voor een vergelijkbare look', 'Inspiratie per ruimte']],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            $this->gallery();
            $this->blog();
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function gallery(): void
    {
        /** @var array{locales: array<string, array{slug: string, blocks: list<array<string, mixed>>}>} $definition */
        $definition = $this->read('seeders/data/corporate/gallery.json');
        $pageId = DB::table('corporate_pages')->where('corporate_key', 'gallery')->value('page_id');

        if (! is_int($pageId)) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'locale', 'content_blocks']) as $row) {
            $blocks = $definition['locales'][$row->locale]['blocks'] ?? null;
            $current = json_decode((string) $row->content_blocks, true);
            $old = self::OLD_GALLERY_HEADINGS[$row->locale] ?? [];

            if (is_array($blocks) && in_array($this->headings((array) ($current['blocks'] ?? [])), $old, true) && ! in_array($this->headings($blocks), $old, true)) {
                DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(PageBlocks::document($blocks), JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }
    }

    private function blog(): void
    {
        /** @var array<string, array{lower_text?: string}> $texts */
        $texts = $this->read('seeders/data/blog/index-texts.json');

        foreach (DB::table('blog_index_texts')->get(['id', 'locale', 'lower_text']) as $row) {
            $written = RichText::store($texts[$row->locale]['lower_text'] ?? null);

            if ($written !== null && trim(strip_tags((string) $row->lower_text)) === '') {
                DB::table('blog_index_texts')->where('id', $row->id)->update(['lower_text' => $written, 'updated_at' => now()]);
            }
        }
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return list<string>
     */
    private function headings(array $blocks): array
    {
        return array_values(array_map(static fn (array $block): string => (string) ($block['text'] ?? ''), array_filter($blocks, static fn (mixed $block): bool => is_array($block) && ($block['type'] ?? null) === 'heading')));
    }

    /**
     * @return array<string, mixed>
     */
    private function read(string $file): array
    {
        return json_decode((string) file_get_contents(database_path($file)), true, flags: JSON_THROW_ON_ERROR);
    }

    public function down(): void {}
};
