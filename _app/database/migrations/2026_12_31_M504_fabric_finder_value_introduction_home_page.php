<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeFabricFinder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The introduction of the home page fabric finder says what the visitor gains instead of how to use the block (spec 094, premium
 * design standard PRM-04, 14.12.2026). Only a language whose introduction is still the first default text is changed: an
 * introduction the editor wrote stays.
 */
return new class extends Migration
{
    /** @var array<string, string> locale => the first default introduction */
    private const array OLD = [
        'tr' => 'Bir ihtiyaca dokunun; ona uyan kategoriler hemen altta açılır.',
        'en' => 'Tap a need and the categories that answer it open right below.',
        'de' => 'Wählen Sie ein Bedürfnis; passende Kategorien erscheinen direkt darunter.',
        'fr' => 'Touchez un besoin : les catégories adaptées s’ouvrent juste en dessous.',
        'nl' => 'Tik op een behoefte en de passende categorieën openen direct eronder.',
    ];

    /** @var array<string, string> locale => the new default introduction */
    private const array NEW = [
        'tr' => 'İhtiyacınızı seçin, size uyan modeli görün. Her model ölçünüze göre kesilir; kumaş numunesi ücretsizdir.',
        'en' => 'Choose what you need and see the model that fits. Every model is cut to size, and fabric samples are free.',
        'de' => 'Wählen Sie Ihr Bedürfnis und sehen Sie das passende Modell. Jedes Modell wird nach Maß gefertigt, Stoffmuster sind kostenlos.',
        'fr' => 'Choisissez votre besoin et découvrez le modèle adapté. Chaque modèle est coupé sur mesure, l’échantillon de tissu est gratuit.',
        'nl' => 'Kies wat u nodig hebt en zie het model dat past. Elk model wordt op maat gesneden, een stofstaal is gratis.',
    ];

    public function up(): void
    {
        $pageId = DB::table('pages')->where('kind', 'home')->value('id');

        if ($pageId === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document['blocks'] ?? null) ? $document['blocks'] : [];
            $changed = false;

            foreach ($blocks as $index => $block) {
                if (($block['type'] ?? null) === HomeFabricFinder::TYPE && self::plain($block['intro'] ?? null) === self::plain(self::OLD[$row->locale] ?? null)) {
                    $blocks[$index]['intro'] = self::NEW[$row->locale];
                    $changed = true;
                }
            }

            if ($changed) {
                DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** A narrow no-break space before the punctuation of French text is the same text as a plain space for this comparison. */
    private static function plain(mixed $text): ?string
    {
        return is_string($text) ? str_replace("\u{202F}", ' ', $text) : null;
    }

    /** Forward only: the editor may write the introduction again in the panel. */
    public function down(): void {}
};
