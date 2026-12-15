<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeSliderBlock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The first slide of the home page carries the page's h1 (spec 065 D). In English, German, French and Dutch it still read "Plise Perde",
 * so five home pages shared one h1 (Screaming Frog crawl, 15.12.2026). The user's decision: the Turkish heading stays, the other
 * languages name the product in their own words. The title is changed only while it still reads "Plise Perde" or holds the
 * brand placeholder of the default layout (which shows the brand name while no slogan is set for the language), the picture's
 * text only while it reads "Plise Perde"; the editor changes both under Home Page › Slider.
 */
return new class extends Migration
{
    private const string UNTRANSLATED = 'Plise Perde';

    /** @var array<string, array{title: string, image_alt: string}> */
    private const array WORDS = [
        'en' => ['title' => 'Pleated Blinds', 'image_alt' => 'Pleated blinds'],
        'de' => ['title' => 'Plissees', 'image_alt' => 'Plissees'],
        'fr' => ['title' => 'Stores plissés', 'image_alt' => 'Stores plissés'],
        'nl' => ['title' => 'Plisségordijnen', 'image_alt' => 'Plisségordijnen'],
    ];

    public function up(): void
    {
        $homeId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($homeId === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $homeId)->whereIn('locale', array_keys(self::WORDS))->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);

            if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                continue;
            }

            $changed = false;

            foreach ($document['blocks'] as $index => $block) {
                if (! is_array($block) || ($block['type'] ?? null) !== 'slider' || ! is_array($block['slides'][0] ?? null)) {
                    continue;
                }

                foreach (self::WORDS[$row->locale] as $field => $words) {
                    $current = $block['slides'][0][$field] ?? null;
                    $placeholder = $field === 'title' && $current === HomeSliderBlock::BRAND_PLACEHOLDER && $this->showsBrandName($row->locale);

                    if ($current === self::UNTRANSLATED || $placeholder) {
                        $document['blocks'][$index]['slides'][0][$field] = $words;
                        $changed = true;
                    }
                }

                break;
            }

            if ($changed) {
                DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** The placeholder shows the language's slogan when one is set; only the bare brand name repeats across languages. */
    private function showsBrandName(string $locale): bool
    {
        $slogans = json_decode((string) DB::table('settings')->where('group', 'general')->where('name', 'brand_slogan')->value('payload'), true);

        return trim((string) (is_array($slogans) ? ($slogans[$locale] ?? '') : '')) === '';
    }

    /** Forward only: the editor may change the slide in the panel. */
    public function down(): void {}
};
