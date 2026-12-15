<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two paragraphs of the Blackout Pleated Blind category text run to 129–177 words in its translations (owner's Ahrefs audit, 15.12.2026:
 * "paragraphs too long"), while the Turkish source keeps them inside its 75–120 word rule. Each is split, without changing a word, where
 * its topic turns: the outer face of the fabric, and the limits of the sleep study. A paragraph that no longer holds the sentence is
 * left alone, so an editor's text is never touched.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> locale => openings of the sentences that start a new paragraph */
    private const array SPLITS = [
        'en' => ['The outer face is visible through the glass', 'The study is small and covers a single night'],
        'de' => ['Die Außenseite sieht man durch das Glas', 'Die Studie ist klein und umfasst nur eine einzige Nacht'],
        'fr' => ['La face extérieure, elle, se voit depuis la vitre', 'L’étude est petite et ne porte que sur une nuit'],
        'nl' => ['De buitenkant is zichtbaar vanaf het raam', 'De studie is klein en omvat één nacht'],
    ];

    public function up(): void
    {
        $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', 'blackout-plise-perde')->value('category_id');

        if ($categoryId === null) {
            return;
        }

        foreach (self::SPLITS as $locale => $openings) {
            $row = DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale);
            $text = (string) (clone $row)->value('lower_text');
            $split = $text;

            foreach ($openings as $opening) {
                $split = (string) preg_replace('/(?<=[.!?;])\s+(?='.preg_quote($opening, '/').')/u', '</p><p>', $split, 1);
            }

            if ($split !== $text) {
                $row->update(['lower_text' => $split]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // Joining the paragraphs again would bring the audit finding back; nothing is restored.
    }
};
